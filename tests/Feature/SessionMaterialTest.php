<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\LearningSession;
use App\Models\SessionMaterial;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

class SessionMaterialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_tutor_uploads_multiple_files_with_private_paths_and_server_owned_metadata(): void
    {
        $booking = $this->newBooking();
        $other = $this->newBooking();
        $pdf = $this->pdf('One');
        $this->actingAs($booking->tutor)->post(route('workspace.materials.store', $booking), [
            'material_file' => $this->file('Lesson notes.pdf', $pdf),
            'learning_session_id' => $other->learningSession->id,
            'uploaded_by' => $booking->learner_id,
            'storage_path' => '../public/notes.pdf',
            'mime_type' => 'text/html',
        ])->assertRedirect(route('workspace.bookings.show', $booking).'#learning-materials')->assertSessionHas('status', 'Learning material uploaded.');

        $first = $booking->learningSession->materials()->sole();
        $this->assertSame('Lesson notes.pdf', $first->original_name);
        $this->assertSame($booking->tutor_id, $first->uploaded_by);
        $this->assertSame('application/pdf', $first->mime_type);
        $this->assertSame('pdf', $first->extension);
        $this->assertSame(strlen($pdf), $first->size_bytes);
        $this->assertMatchesRegularExpression('~\Alearning-materials/'.$booking->learningSession->id.'/[a-f0-9]{40}\.pdf\z~', $first->storage_path);
        $this->assertSame($pdf, Storage::disk('local')->get($first->storage_path));
        Storage::disk('public')->assertMissing($first->storage_path);
        $this->assertArrayNotHasKey('storage_path', $first->toArray());

        $this->upload($booking, $this->file('Second file.pdf', $this->pdf('Two')))->assertRedirect();
        $this->assertDatabaseCount('session_materials', 2);
        $this->get(route('workspace.bookings.show', $booking))->assertOk()->assertSee('Lesson notes.pdf')->assertSee('Second file.pdf')
            ->assertSee($booking->tutor->name)->assertDontSee($first->storage_path);
        $this->get(route('workspace.teaching'))->assertOk()->assertSee('#learning-materials');
    }

    #[DataProvider('approvedExtensions')]
    public function test_supported_document_and_image_content_is_accepted(string $extension): void
    {
        $booking = $this->newBooking();
        $contents = match ($extension) {
            'docx', 'pptx' => $this->office($extension),
            'jpg', 'jpeg' => file_get_contents(base_path('landing/Assets/Images/Illustrations/skill-sharing.jpg')),
            'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII='),
            default => $this->pdf('Example'),
        };

        $this->actingAs($booking->tutor);
        $this->upload($booking, $this->file('Material.'.$extension, $contents))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('session_materials', ['extension' => $extension, 'size_bytes' => strlen($contents)]);
    }

    public static function approvedExtensions(): array
    {
        return array_map(fn (string $extension) => [$extension], ['pdf', 'docx', 'pptx', 'jpg', 'jpeg', 'png']);
    }

    public function test_invalid_files_do_not_leave_metadata_or_stored_files(): void
    {
        $booking = $this->newBooking();
        $this->actingAs($booking->tutor);

        foreach ([
            $this->file('notes.txt', 'Notes'),
            $this->file('notes.pdf.exe', $this->pdf('Invalid extension')),
            $this->file('wrong.png', $this->pdf('Wrong type')),
            UploadedFile::fake()->create('claimed.pdf', 1, 'application/pdf'),
            UploadedFile::fake()->create('too-big.pdf', 10241, 'application/pdf'),
            $this->file('empty.pdf', ''),
            $this->file('broken.pdf', '%PDF-1.4'."\n".'no trailer'),
            $this->file('archive.docx', $this->zip(['readme.txt' => 'Ordinary archive'])),
            $this->file('swapped.pptx', $this->office('docx')),
            $this->file('broken.docx', $this->office('docx', '<w:document>')),
        ] as $file) {
            $this->upload($booking, $file)->assertSessionHasErrorsIn('materials', 'material_file');
        }
        $this->post(route('workspace.materials.store', $booking))->assertSessionHasErrorsIn('materials', 'material_file');
        $this->assertDatabaseCount('session_materials', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_participants_can_download_an_attachment_and_outsiders_have_no_access(): void
    {
        $booking = $this->newBooking();
        $contents = $this->pdf('Download');
        $material = $this->createMaterial($booking, 'Résumé - lesson.pdf', $contents);
        $download = route('workspace.materials.download', [$booking, $material]);
        $outside = User::factory()->create(['role' => 'admin']);

        auth()->logout();
        $this->get($download)->assertRedirectToRoute('login');
        $this->actingAs($outside)->get($download)->assertForbidden();
        $this->get(route('workspace.bookings.show', $booking))->assertForbidden();
        $this->upload($booking, $this->file('Another.pdf', $contents))->assertForbidden();

        foreach ([$booking->tutor, $booking->learner] as $participant) {
            $response = $this->actingAs($participant)->get($download)->assertOk()->assertDownload()
                ->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Content-Length', (string) strlen($contents));
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString(rawurlencode('Résumé - lesson.pdf'), $response->headers->get('Content-Disposition'));
            $this->assertSame($contents, $response->streamedContent());
        }

        $this->get('/storage/'.$material->storage_path)->assertNotFound();
        $this->get(route('workspace.learning'))->assertOk()->assertSee('#learning-materials');
        $this->get(route('workspace.bookings.show', $booking))->assertSee('Download')->assertDontSee('Upload material')
            ->assertDontSee('Replace learning material')->assertDontSee('Delete material');
        $this->upload($booking, $this->file('Forbidden.pdf', $contents))->assertForbidden();
        $this->replace($booking, $material, $this->file('Forbidden.pdf', $contents))->assertForbidden();
        $this->delete(route('workspace.materials.destroy', [$booking, $material]), ['confirm' => 1])->assertForbidden();
    }

    public function test_cross_booking_and_missing_session_references_are_rejected(): void
    {
        $booking = $this->newBooking();
        $material = $this->createMaterial($booking);
        $other = $this->newBooking($booking->tutor);
        $this->get(route('workspace.materials.download', [$other, $material]))->assertNotFound();
        $this->replace($other, $material, $this->file('New.pdf', $this->pdf('Cross reference')))->assertNotFound();
        $this->delete(route('workspace.materials.destroy', [$other, $material]), ['confirm' => 1])->assertNotFound();
        $this->assertModelExists($material);
        Storage::disk('local')->assertExists($material->storage_path);

        $missing = $this->newBooking($booking->tutor, withRecord: false);
        $this->upload($missing, $this->file('New.pdf', $this->pdf('No session')))->assertNotFound();
        $this->assertDatabaseCount('session_materials', 1);
    }

    public function test_replacement_preserves_the_old_file_on_failure_and_serves_the_new_one_on_success(): void
    {
        $booking = $this->newBooking();
        $material = $this->createMaterial($booking);
        $previous = $material->storage_path;
        $replacement = $this->pdf('Replacement document');

        $this->replace($booking, $material, $this->file('v2.png', $replacement))->assertSessionHasErrorsIn('materials', 'material_file');
        Storage::disk('local')->assertExists($previous);
        $this->replace($booking, $material, $this->file('Version two.pdf', $replacement))
            ->assertRedirect()->assertSessionHas('status', 'Learning material replaced.');
        $material->refresh();
        $this->assertNotSame($previous, $material->storage_path);
        $this->assertSame('Version two.pdf', $material->original_name);
        $this->assertSame(strlen($replacement), $material->size_bytes);
        Storage::disk('local')->assertMissing($previous);
        $this->assertSame($replacement, Storage::disk('local')->get($material->storage_path));
        $this->actingAs($booking->learner)->get(route('workspace.materials.download', [$booking, $material]))
            ->assertDownload('Version two.pdf')->assertStreamedContent($replacement);

        Event::listen('eloquent.updating: '.SessionMaterial::class, static fn () => false);
        $this->actingAs($booking->tutor);
        $this->replace($booking, $material, $this->file('Failed write.pdf', $this->pdf('Failed database update')))
            ->assertSessionHasErrorsIn('materials', 'material_file');
        $this->assertSame('Version two.pdf', $material->fresh()->original_name);
        $this->assertSame([$material->storage_path], Storage::disk('local')->allFiles());
    }

    public function test_metadata_creation_and_deletion_failures_preserve_storage_consistency(): void
    {
        $booking = $this->newBooking();
        $material = $this->createMaterial($booking);
        Event::listen('eloquent.creating: '.SessionMaterial::class, static fn () => false);
        $this->upload($booking, $this->file('Unsaved.pdf', $this->pdf('Failed database create')))
            ->assertSessionHasErrorsIn('materials', 'material_file');

        Event::listen('eloquent.deleting: '.SessionMaterial::class, static fn () => false);
        $this->delete(route('workspace.materials.destroy', [$booking, $material]), ['confirm' => 1])
            ->assertSessionHasErrorsIn('materials', 'material_file');
        $this->assertModelExists($material);
        $this->assertSame([$material->storage_path], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('session_materials', 1);
    }

    public function test_delete_confirms_cleanup_and_preserves_booking_and_credit_history(): void
    {
        $booking = $this->newBooking();
        $wallet = Wallet::factory()->for($booking->learner)->create(['available_minutes' => 30, 'reserved_minutes' => 30]);
        $entry = CreditTransaction::factory()->for($wallet)->create(['available_delta_minutes' => 60]);
        $material = $this->createMaterial($booking);
        $url = route('workspace.materials.destroy', [$booking, $material]);

        $this->delete($url)->assertSessionHasErrorsIn('materials', 'confirm');
        $this->delete($url, ['confirm' => 1])->assertRedirect()->assertSessionHas('status', 'Learning material deleted.');
        $this->assertModelMissing($material);
        Storage::disk('local')->assertMissing($material->storage_path);
        $this->delete($url, ['confirm' => 1])->assertNotFound();
        $this->get(route('workspace.materials.download', [$booking, $material]))->assertNotFound();
        $this->assertModelExists($booking);
        $this->assertModelExists($booking->learningSession);
        $this->assertModelExists($entry);
        $this->assertSame([30, 30], [$wallet->fresh()->available_minutes, $wallet->fresh()->reserved_minutes]);
    }

    public function test_lifecycle_controls_completed_and_cancelled_access(): void
    {
        $booking = $this->newBooking();
        $material = $this->createMaterial($booking);
        $details = route('workspace.bookings.show', $booking);
        $download = route('workspace.materials.download', [$booking, $material]);
        $delete = route('workspace.materials.destroy', [$booking, $material]);
        $pdf = $this->pdf('Status check');

        foreach ([BookingStatus::InProgress, BookingStatus::AwaitingConfirmation] as $status) {
            $booking->forceFill(['status' => $status])->save();
            $this->actingAs($booking->tutor)->get($details)->assertOk()->assertSee('Upload material');
            $this->replace($booking, $material, $this->file('Updated.pdf', $pdf))->assertRedirect();
            $this->actingAs($booking->learner)->get($download)->assertDownload('Updated.pdf')->assertStreamedContent($pdf);
        }

        $booking->forceFill(['status' => BookingStatus::Completed])->save();
        $this->actingAs($booking->learner)->get($details)->assertOk()->assertSee('read-only')->assertSee('Updated.pdf');
        $this->get($download)->assertDownload('Updated.pdf')->assertStreamedContent($pdf);
        $this->actingAs($booking->tutor)->get($details)->assertOk()->assertSee('read-only')->assertDontSee('Upload material');
        $this->upload($booking, $this->file('More.pdf', $pdf))->assertForbidden();
        $this->replace($booking, $material, $this->file('More.pdf', $pdf))->assertForbidden();
        $this->delete($delete, ['confirm' => 1])->assertForbidden();

        $booking->forceFill(['status' => BookingStatus::Cancelled, 'cancelled_by' => $booking->tutor_id, 'cancelled_at' => now()])->save();
        $this->actingAs($booking->learner)->get($details)->assertOk()->assertSee('Learner access')->assertDontSee('Updated.pdf');
        $this->get($download)->assertForbidden();
        $this->actingAs($booking->tutor)->get($download)->assertDownload('Updated.pdf')->assertStreamedContent($pdf);
        $this->upload($booking, $this->file('More.pdf', $pdf))->assertForbidden();
        $this->replace($booking, $material, $this->file('More.pdf', $pdf))->assertForbidden();
        $this->delete($delete, ['confirm' => 1])->assertRedirect();
        $this->assertDatabaseCount('credit_transactions', 0);
    }

    public function test_missing_and_invalid_storage_references_are_safe(): void
    {
        $booking = $this->newBooking();
        $missing = $this->createMaterial($booking);
        $path = $missing->storage_path;
        Storage::disk('local')->delete($path);
        $this->get(route('workspace.bookings.show', $booking))->assertOk()->assertSee('File unavailable');
        $this->get(route('workspace.materials.download', [$booking, $missing]))->assertNotFound();
        $this->delete(route('workspace.materials.destroy', [$booking, $missing]), ['confirm' => 1])->assertRedirect();

        $sibling = $this->createMaterial($this->newBooking($booking->tutor));
        $unsafe = $this->createMaterial($booking);
        $unsafe->forceFill(['storage_path' => str_replace('/'.$sibling->learning_session_id.'/', '/'.$booking->learningSession->id.'/../'.$sibling->learning_session_id.'/', $sibling->storage_path)])->save();

        $this->get(route('workspace.materials.download', [$booking, $unsafe]))->assertNotFound();
        $this->delete(route('workspace.materials.destroy', [$booking, $unsafe]), ['confirm' => 1])->assertRedirect();
        Storage::disk('local')->assertExists($sibling->storage_path);
        $this->assertModelExists($sibling);
    }

    public function test_oversized_http_request_shows_an_actionable_413(): void
    {
        $booking = $this->newBooking();
        $this->withServerVariables(['CONTENT_LENGTH' => 1024 * 1024 * 1024])
            ->post(route('workspace.materials.store', $booking))
            ->assertStatus(413)->assertSee('choose a file up to 10 MiB');
    }

    private function newBooking(?User $tutor = null, bool $withRecord = true): Booking
    {
        $tutor ??= User::factory()->create();
        $skill = SkillOffering::factory()->for($tutor, 'tutor')->create(['duration_minutes' => 60]);
        $start = now()->addDays(2 + $tutor->availabilities()->count())->startOfHour();
        $slot = Availability::factory()->for($tutor, 'tutor')->create(['starts_at' => $start, 'ends_at' => $start->copy()->addHour()]);
        $booking = Booking::factory()->for($skill, 'skillOffering')->for($slot)->create();
        if ($withRecord) {
            LearningSession::factory()->for($booking)->create();
        }

        return $booking;
    }

    private function createMaterial(Booking $booking, string $name = 'Study notes.pdf', ?string $contents = null): SessionMaterial
    {
        $this->actingAs($booking->tutor);
        $this->upload($booking, $this->file($name, $contents ?? $this->pdf('Lesson notes')))->assertRedirect()->assertSessionHasNoErrors();

        return $booking->learningSession->materials()->latest('id')->firstOrFail();
    }

    private function upload(Booking $booking, UploadedFile $file): TestResponse
    {
        return $this->post(route('workspace.materials.store', $booking), ['material_file' => $file]);
    }

    private function replace(Booking $booking, SessionMaterial $material, UploadedFile $file): TestResponse
    {
        return $this->patch(route('workspace.materials.update', [$booking, $material]), ['material_file' => $file]);
    }

    private function file(string $name, string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    private function pdf(string $title): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 320 240] >>',
            '<< /Title ('.$title.') >>',
        ];
        $pdf = "%PDF-1.4\n";
        $xref = "0000000000 65535 f \n";
        foreach ($objects as $index => $object) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        return $pdf."xref\n0 5\n".$xref."trailer\n<< /Size 5 /Root 1 0 R /Info 4 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }

    private function office(string $extension, ?string $invalidMain = null): string
    {
        [$name, $type, $xml] = $extension === 'docx'
            ? ['word/document.xml', 'wordprocessingml.document', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body/></w:document>']
            : ['ppt/presentation.xml', 'presentationml.presentation', '<p:presentation xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"><p:sldIdLst/></p:presentation>'];

        return $this->zip([
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/'.$name.'" ContentType="application/vnd.openxmlformats-officedocument.'.$type.'.main+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="'.$name.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"/></Relationships>',
            $name => $invalidMain ?? $xml,
        ]);
    }

    private function zip(array $entries): string
    {
        $path = tempnam(sys_get_temp_dir(), 'timebank-test-zip-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();
        $contents = file_get_contents($path);
        unlink($path);

        return $contents;
    }
}
