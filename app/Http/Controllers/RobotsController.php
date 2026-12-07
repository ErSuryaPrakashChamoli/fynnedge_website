<?php

namespace App\Http\Controllers;

use App\Support\Seo\RobotsTxt;
use Illuminate\Http\Response;

/**
 * /robots.txt is served by Laravel, not as a static public/robots.txt file, so
 * that admins control it from Admin → SEO & Performance → robots.txt and it
 * stays consistent with the sitewide indexing switch — a static file cannot
 * say "Disallow: /" the moment an admin turns indexing off, nor drop the AI
 * crawlers when they opt out of them. RobotsTxt decides what it says.
 *
 * Because it is a route, nginx needs `try_files` on its `location =
 * /robots.txt` block (docker/nginx/nginx.conf); the stock block matched the
 * URI, found no file and returned 404 without ever reaching index.php.
 */
class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        return response(RobotsTxt::render())
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
