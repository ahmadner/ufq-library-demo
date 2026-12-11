# UFQ Study Library (demo)

**Live demo:** [https://library.ahmadner.top/](https://library.ahmadner.top/)

Working copy of the university book library I built for 1,500+ students: search by course code, download PDFs, upload notes and moderate them in an admin panel. Every book here is fictional.

![UFQ Study Library (demo) screenshot](docs/library.png)
![UFQ Study Library (demo) screenshot](docs/library-admin.png)

## Features

- Instant search, faculty filters, sorting and pagination
- PDF uploads checked with `finfo` and magic bytes, page count extracted, queued for review (the demo discards the file after checking)
- Sample PDFs generated on the fly with a tiny pure-PHP PDF writer
- Download counters with per-session rate limiting
- Admin panel (login `admin` / `demo1234`): approve or reject uploads, 14-day download chart, top books, downloads by faculty

## Tech stack

PHP 8, SQLite, finfo, on-the-fly PDF. No framework and no build step, so it runs on plain shared hosting.

## Run it locally

Requires PHP 8.1+ with the `pdo_sqlite` extension and `fileinfo`.

```bash
git clone https://github.com/ahmadner/ufq-library-demo.git
cd ufq-library-demo
php -S localhost:8000
# open http://localhost:8000
```

The SQLite database is created and seeded automatically on the first request. In production it lives outside the web root (`~/demo-data/`) and is rebuilt every 24 hours, so visitors can click around freely.

## About the data

Everything shown (names, people, numbers, books, bookings) is fictional seed data. No real client data is included.

## Author

Built by **Ahmad Nueirat**, Full Stack Developer & DevOps Engineer.
[Portfolio](https://ahmadner.github.io/) · [Services](https://services.ahmadner.top/) · [LinkedIn](https://www.linkedin.com/in/ahmadner/) · [Upwork](https://www.upwork.com/freelancers/~01c0e5e3dfc3cd498b)

Need your app deployed, Dockerized or wired into CI/CD? See the [fixed-price packages](https://services.ahmadner.top/#packages).

## License

MIT
