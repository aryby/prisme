<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Website content management

Administrators can manage the homepage slider and partner logos from **Website Content** in the `/admin` panel. Both sections support image uploads, visibility controls, and display ordering; slides also support titles and captions, while partner logos can link to partner websites. Migrations create the existing slider and partner logos as editable entries.

For uploaded images to be served from Laravel's public disk, create the public storage link once:

```sh
php artisan storage:link
```

The PHP runtime must also allow uploads larger than 10 MB for slider images. Set `upload_max_filesize` to at least `16M` and `post_max_size` to at least `20M`, then restart the PHP web server. Livewire's temporary upload limit is configured to 16 MB; the slider form accepts images up to 10 MB.

Administrators can upload and email a PDF certificate from a paper's edit page, customizing the email subject and message for each send. Authors can download certificates attached to their submissions from the author dashboard.

Paper submissions require either a PDF or a DOCX file (maximum 10 MB). Administrators can attach or replace a DOCX from the paper editor; authors and admins can download it from their dashboards, and assigned reviewers can download DOCX submissions from their review pages.

## Email open tracking

Recipients can opt in to first-party email open tracking from their dashboard profile. Tracking pixels are only added to HTML emails sent to one verified recipient who has opted in; the `log` and `array` mailers are excluded. Open records are visible to admins at `/admin/mail-open-trackings` and are pruned after 30 days when Laravel's scheduler is running. Set `APP_URL` to the public HTTPS address of the app for pixel URLs to work. Email clients may block or preload images, so open counts are approximate and tracking pixels may affect deliverability.

Resending from `/admin/mails` requires choosing a user account and sends only to that user's current email address. Resends are queued, so a queue worker must be running.

## Namecheap email inboxes

Admins can read incoming IMAP messages from **Emails → Réception IMAP** in `/admin`. Add each mailbox under **Emails → Boîtes de réception**. Namecheap Private Email uses `mail.privateemail.com`, port `993`, and SSL by default; if the email service is hosted elsewhere by Namecheap, use the IMAP host and port provided for that service. The IMAP username is usually the full email address.

Mailbox passwords are encrypted in the database with Laravel's `APP_KEY`; keep that key secret and stable, and configure it before adding accounts. The inbox displays the latest 30 messages and loads message bodies as plain text, so remote HTML and embedded content are not rendered. Run `php artisan migrate` after deploying.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
