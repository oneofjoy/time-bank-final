<?php

use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\Wallet;
use App\Services\BookingWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connection = DB::connection();
if (! $app->environment('testing') || $connection->getDriverName() !== 'mysql'
    || $connection->getConfig('host') !== '127.0.0.1' || (int) $connection->getConfig('port') <= 1024
    || (int) $connection->getConfig('port') === 3306 || filled($connection->getConfig('url'))
    || ! preg_match('/\Atimebank_phase6_[a-f0-9]{8}\z/', $connection->getDatabaseName())) {
    throw new LogicException('Use an isolated, migrated MariaDB instance and a dedicated Phase 6 test database.');
}

if (($argv[1] ?? null) === 'worker') {
    try {
        [$action, $memberId, $target, $slotId] = array_pad(array_slice($argv, 2), 4, null);
        $member = User::findOrFail($memberId);
        $workflow = app(BookingWorkflow::class);
        match ($action) {
            'book' => $workflow->book($member, (int) $target, (int) $slotId),
            'confirm' => $workflow->confirm($member, Booking::findOrFail($target), 5),
            'cancel' => $workflow->cancel($member, Booking::findOrFail($target)),
            default => throw new LogicException('Unexpected race action.'),
        };
        echo 'committed';
    } catch (ValidationException $exception) {
        echo 'rejected:'.implode(',', array_keys($exception->errors()));
    }

    exit;
}

$assertions = 0;
function check(bool $condition, string $message): void
{
    global $assertions;
    $assertions++;
    if (! $condition) {
        fwrite(STDERR, $message.PHP_EOL);
        exit(1);
    }
}

function member(int $available = 0): User
{
    $member = User::factory()->create();
    Wallet::factory()->for($member)->create(['available_minutes' => $available]);

    return $member;
}

function offer(User $tutor, CarbonImmutable $start): array
{
    $skill = SkillOffering::factory()->for($tutor, 'tutor')->create(['duration_minutes' => 60, 'is_active' => true]);
    $slot = Availability::factory()->for($tutor, 'tutor')->create(['starts_at' => $start, 'ends_at' => $start->addHour()]);

    return [$skill->id, $slot->id];
}

function awaiting(User $learner, User $tutor, int $elapsedMinutes = 60): Booking
{
    $workflow = app(BookingWorkflow::class);
    $start = CarbonImmutable::now()->subHours(3)->startOfMinute();
    [$skill, $slot] = offer($tutor, $start);
    try {
        Date::setTestNow($start->subHour());
        $booking = $workflow->book($learner, $skill, $slot);
        Date::setTestNow($start);
        $workflow->start($tutor, $booking);
        Date::setTestNow($start->addMinutes($elapsedMinutes));
        $workflow->end($tutor, $booking);

        return $booking->refresh();
    } finally {
        Date::setTestNow();
    }
}

function race(string $label, int $sharedUser, array $operations, string $rejectedField): void
{
    $workers = [];
    $waiting = [];
    $bothBlocked = false;
    DB::beginTransaction();
    try {
        User::query()->lockForUpdate()->findOrFail($sharedUser);
        foreach ($operations as $arguments) {
            $process = proc_open(
                [PHP_BINARY, __FILE__, 'worker', ...array_map('strval', $arguments)],
                [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
                $pipes,
                dirname(__DIR__, 2),
                null,
                ['bypass_shell' => true],
            );
            if (! is_resource($process)) {
                throw new RuntimeException('Could not start a separate Laravel process.');
            }
            fclose($pipes[0]);
            $workers[] = [$process, $pipes[1], $pipes[2]];
        }

        $until = microtime(true) + 12;
        $since = microtime(true);
        while (microtime(true) < $until) {
            $observed = collect(DB::select('show full processlist'))
                ->filter(fn ($thread) => str_contains($thread->Info ?? '', 'from `users`') && str_contains($thread->Info, 'for update'))
                ->pluck('Id')->sort()->values()->all();
            if ($observed !== $waiting) {
                $waiting = $observed;
                $since = microtime(true);
            }
            if (count($waiting) === 2 && microtime(true) - $since >= 0.3) {
                $bothBlocked = true;
                break;
            }
            usleep(100000);
        }
    } finally {
        DB::rollBack();
    }

    $outcomes = [];
    foreach ($workers as [$process, $stdout, $stderr]) {
        $outcomes[] = trim(stream_get_contents($stdout));
        $error = trim(stream_get_contents($stderr));
        fclose($stdout);
        fclose($stderr);
        $exit = proc_close($process);
        check($exit === 0 && $error === '', 'A race process terminated unexpectedly. Exit '.$exit.', stderr: '.$error);
    }
    sort($outcomes);
    check($outcomes === ['committed', 'rejected:'.$rejectedField], 'Expected one commit and one domain rejection for '.$label.'. Outcomes: '.implode(', ', $outcomes));
    check($bothBlocked, 'Both MariaDB worker threads must remain blocked on the held row lock before release.');
    echo "PASS $label (two blocked FOR UPDATE statements observed)\n";
}

function balance(User $user, int $available, int $reserved): bool
{
    $wallet = $user->wallet()->firstOrFail();

    return $wallet->available_minutes === $available && $wallet->reserved_minutes === $reserved;
}

$server = DB::selectOne('select version() as version, @@port as port');
check(str_contains($server->version, 'MariaDB') && (int) $server->port === (int) $connection->getConfig('port'), 'Expected the isolated MariaDB server.');
check(DB::selectOne("select engine from information_schema.tables where table_schema = database() and table_name = 'users'")->engine === 'InnoDB', 'Expected InnoDB row locks.');
check(DB::table('users')->doesntExist(), 'Start the race suite with a fresh, empty test database.');
$start = CarbonImmutable::tomorrow()->setHour(10);

$tutor = member();
$first = member(60);
$second = member(60);
[$skill, $slot] = offer($tutor, $start);
race('same teaching slot', $tutor->id, [['book', $first->id, $skill, $slot], ['book', $second->id, $skill, $slot]], 'availability_id');
check(Booking::query()->where('availability_id', $slot)->count() === 1, 'Exactly one booking must claim the slot.');
check((balance($first, 0, 60) && balance($second, 60, 0)) || (balance($second, 0, 60) && balance($first, 60, 0)), 'Only the winning learner reserves credits.');

$learner = member(60);
[$skillA, $slotA] = offer(member(), $start);
[$skillB, $slotB] = offer(member(), $start->addHours(2));
race('one wallet across distinct slots', $learner->id, [['book', $learner->id, $skillA, $slotA], ['book', $learner->id, $skillB, $slotB]], 'credits');
check(balance($learner, 0, 60) && $learner->learningBookings()->count() === 1, 'Concurrent booking must not overspend the wallet.');

$shared = member(60);
$otherLearner = member(60);
[$sharedSkill, $sharedSlot] = offer($shared, $start);
[$otherSkill, $otherSlot] = offer(member(), $start->addMinutes(30));
race('overlap across teaching and learning roles', $shared->id, [['book', $shared->id, $otherSkill, $otherSlot], ['book', $otherLearner->id, $sharedSkill, $sharedSlot]], 'availability_id');
check(Booking::query()->forMembers([$shared->id])->count() === 1, 'The same member may hold only one overlapping appointment.');

$learner = member(60);
$tutor = member();
$booking = awaiting($learner, $tutor, 12);
race('repeated review for a shortened session', $learner->id, [['confirm', $learner->id, $booking->id], ['confirm', $learner->id, $booking->id]], 'session');
check($booking->refresh()->status === BookingStatus::Completed && $booking->creditTransactions()->count() === 3, 'Settlement must append one debit and one credit.');
check($booking->learningSession->learner_rating === 5 && $booking->learningSession->billed_minutes === 12, 'The review and billed duration must be stored exactly once.');
check(balance($learner, 48, 0) && balance($tutor, 12, 0), 'A shortened session must transfer the billed credits and return the remainder exactly once.');

$learner = member(60);
$tutor = member();
[$skill, $slot] = offer($tutor, $start);
$booking = app(BookingWorkflow::class)->book($learner, $skill, $slot);
race('repeated cancellation by both participants', $learner->id, [['cancel', $learner->id, $booking->id], ['cancel', $tutor->id, $booking->id]], 'session');
check($booking->refresh()->status === BookingStatus::Cancelled && $booking->creditTransactions()->where('type', CreditMovement::Refund)->count() === 1, 'Cancellation must append one refund.');
check(balance($learner, 60, 0) && $tutor->availabilities()->open()->whereKey($slot)->exists(), 'Cancellation must release the wallet and slot.');

$learner = member(60);
$tutor = member();
$booking = awaiting($learner, $tutor);
race('settlement against ineligible cancellation', $learner->id, [['confirm', $learner->id, $booking->id], ['cancel', $tutor->id, $booking->id]], 'session');
check($booking->refresh()->status === BookingStatus::Completed && $booking->creditTransactions()->where('type', CreditMovement::Refund)->doesntExist(), 'Settlement and refund must remain mutually exclusive.');
check(balance($learner, 0, 0) && balance($tutor, 60, 0), 'The winning settlement transfers credits once.');

echo "MariaDB $server->version: 6 simultaneous cases passed ($assertions assertions).\n";
