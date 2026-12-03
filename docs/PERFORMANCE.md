# Phase 8 performance and storage

Measurements were taken from the local Windows/XAMPP checkout on 3 December 2026. Bytes are on-disk file lengths. The development cache and log totals are a point-in-time sample.

| Area | Files | Bytes |
| --- | ---: | ---: |
| Production package, staged with runtime vendor dependencies | 5,804 | 26,834,801 |
| Composer production dependencies | 5,596 | 23,761,072 |
| Production staging before Composer | 208 | 3,073,729 |
| Vite assets including both fonts and the manifest | 6 | 104,209 |
| Published landing including its local publication manifest | 41 | 2,365,625 |
| Private avatars | 0 | 0 |
| Private skill covers | 3 | 406,797 |
| Private learning materials | 0 | 0 |
| Application log | 1 | 2,470 |
| Bootstrap cache | 2 | 21,776 |
| Framework data cache | 12 | 222 |
| Compiled Blade cache | 109 | 785,819 |
| File-backed sessions | 3 | 606 |
| Designated project temp folders | Absent | 0 |

The application-managed storage audit found two skill-cover files without database references. It found zero missing, invalid, or size-mismatched records. The audit retained the files. PHP and hosting temporary directories outside the project and account disk quotas were outside the measurement.

## Browser measurement

The Chrome headless workflow reported the following local navigation samples. The authenticated figures were captured on navigation after login or registration and include redirect and first-use costs. Transfer bytes and request counts come from the browser timing API. These figures describe the development server on loopback.

| Page | DOM ready | Load | Requests | Transfer bytes |
| --- | ---: | ---: | ---: | ---: |
| Published landing | 126 ms | 221 ms | 15 | 875,556 |
| Admin overview | 1,755 ms | 1,774 ms | 7 | 275,238 |
| Member overview | 4,740 ms | 4,771 ms | 8 | 701,305 |

## Server and frontend costs

- Admin lists paginate 20 records and eager-load selected related fields. Dashboard counters use aggregates, and recent bookings are limited to five. Integrity checks run as a single read-only statement when requested. The storage audit is on demand and caps each managed directory and metadata scan at 5,000 entries. It labels partial results.
- Existing catalog, actor/time, credit ledger, and material indexes support normal queries and relationships. Broad substring admin search and cross-account aggregate scans can still become expensive as data grows. No index migration was justified for the current dataset.
- The published landing already contains the full HTML, removing fragment fetches during normal HTTP rendering. The hero retains high fetch priority, and lower-section illustrations are lazy-loaded. The hero JPEG is 299,419 bytes. The separate 418,324-byte workspace illustration is referenced by the member overview and remains in the build. Vite produced 34.05 kB workspace CSS and 4.15 kB workspace JavaScript before transport compression.
- Booking availability and wallet balances are read from current records. Production uses server-rendered Blade, file-backed cache and sessions, synchronous work, and compiled assets. It can run without persistent Node, Redis, or queue workers. Use configuration, route, and Blade caching in the hosting environment.
- Materials retain the 10 MiB per-file limit. A total quota was considered and deferred pending measured demand and provider limits. The production baseline is about 26.8 MB before uploaded files, database storage, logs, sessions, PHP temp usage and backups. CPU, memory, worker, disk, and cron figures in the hosting brief are planning assumptions.
