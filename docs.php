<?php
declare(strict_types=1);

$pageTitle = 'Documentation — NYC TaxiTrack';
$basePath = '';

require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/header.php';
?>

<h2 class="h4 mb-3">Project documentation</h2>

<section class="mb-5">
    <h3 class="h5">1. Project overview</h3>
    <p><strong>NYC TaxiTrack</strong> is a web-based application for searching, filtering, inserting, updating, and deleting NYC Yellow Taxi trip records in PostgreSQL. It is intended for city planners, residents, researchers, and analysts exploring TLC trip data.</p>
    <p>The dataset follows the <a href="https://www.nyc.gov/site/tlc/about/tlc-trip-record-data.page" target="_blank" rel="noopener">NYC TLC Trip Record Data</a> program. Reference documentation includes the
        <a href="https://www.nyc.gov/assets/tlc/downloads/pdf/data_dictionary_trip_records_yellow.pdf" target="_blank" rel="noopener">Yellow taxi data dictionary (PDF)</a> and
        <a href="https://data.cityofnewyork.us/Transportation/2023-Yellow-Taxi-Trip-Data/4b4i-vvec" target="_blank" rel="noopener">NYC Open Data (2023 sample)</a>.
    </p>
</section>

<section class="mb-5">
    <h3 class="h5">2. App and team information</h3>
    <table class="table table-sm table-bordered w-auto">
        <tbody>
            <tr><th scope="row">App name</th><td>NYC TaxiTrack</td></tr>
            <tr><th scope="row">Version</th><td>1.0</td></tr>
            <tr><th scope="row">Author</th><td>Salem Ben-Kalefa</td></tr>
            <tr><th scope="row">Course</th><td>Database Systems</td></tr>
            <tr><th scope="row">Instructor</th><td>Dr. Farah Kamw</td></tr>
            <tr><th scope="row">Institution</th><td>Wayne State University</td></tr>
            <tr><th scope="row">Development period</th><td>4/3/26 – 4/14/26</td></tr>
            <tr><th scope="row">Web URL</th><td>[Deployment URL] (local: <code>http://localhost/taxitrack/</code>)</td></tr>
        </tbody>
    </table>
</section>

<section class="mb-5">
    <h3 class="h5">3. Tools and hardware requirements</h3>
    <h4 class="h6">Software</h4>
    <ul>
        <li>PostgreSQL 14+</li>
        <li>pgAdmin 4 (optional, for administration)</li>
        <li>PHP 8.0+ with PDO and <code>pdo_pgsql</code> enabled</li>
        <li>Apache via XAMPP / WAMP / MAMP</li>
        <li>HTML5, CSS3, JavaScript; Bootstrap 5 (CDN)</li>
        <li>Chart.js (CDN) for the dashboard</li>
    </ul>
    <h4 class="h6">Hardware (minimum)</h4>
    <ul>
        <li>RAM: 8 GB (16 GB recommended)</li>
        <li>Disk: 12 GB+ free</li>
        <li>OS: Windows 10, macOS 11+, or Ubuntu 20.04+</li>
    </ul>
</section>

<section class="mb-5">
    <h3 class="h5">4. Setup instructions</h3>
    <ol>
        <li>Install <a href="https://www.postgresql.org/download/" target="_blank" rel="noopener">PostgreSQL</a> and ensure the service is running.</li>
        <li>Install PHP 8+ (e.g. from <a href="https://windows.php.net/download/" target="_blank" rel="noopener">windows.php.net</a>) or use XAMPP/Laragon. In <code>php.ini</code>, enable <code>extension=pdo_pgsql</code>.</li>
        <li>In pgAdmin (or <code>psql</code>), create a database named <code>taxitrack</code>.</li>
        <li>Open the Query Tool and run <code>sql/schema.sql</code> from this project to create tables, indexes, and reference rows for <code>payment_types</code> and <code>rate_codes</code>.</li>
        <li>Import the TLC <strong>taxi zone lookup</strong> CSV into <code>taxi_zones</code> using pgAdmin’s Import/Export (or copy), mapping columns to <code>location_id</code>, <code>borough</code>, <code>zone</code>, <code>service_zone</code>.</li>
        <li>Optional: run <code>sql/seed_demo.sql</code> for two demo zones and sample trips if you have no TLC trip file yet.</li>
        <li>Edit <code>config/db.php</code>: set <code>$host</code>, <code>$port</code>, <code>$dbname</code>, <code>$user</code>, and <code>$password</code> for your PostgreSQL user.</li>
        <li><strong>Run the app:</strong> either double-click <code>start-dev-server.bat</code> (PHP built-in server at <code>http://localhost:8080/</code>), or copy the project to your web root (e.g. <code>C:\xampp\htdocs\taxitrack</code>) and open <code>http://localhost/taxitrack/</code> after starting Apache. See <code>README.md</code> for details.</li>
    </ol>
</section>

<section class="mb-5">
    <h3 class="h5">5. User guide</h3>
    <dl>
        <dt>Main page — Search trips</dt>
        <dd>Use filters (zones, date range, payment, rate, fare range) and click <strong>Search</strong>. Results appear in a paginated table.</dd>
        <dt>Add trip</dt>
        <dd>Complete all required fields; total must be at least fare + tip. On success, the new <code>trip_id</code> is shown.</dd>
        <dt>Delete trip</dt>
        <dd>Enter a trip ID and/or filters, then <strong>Search</strong>. Select rows, open the confirmation modal, and confirm. You cannot delete without providing an ID or at least one filter.</dd>
        <dt>Update trip</dt>
        <dd>Enter <code>trip_id</code>, click <strong>Find trip</strong>, edit fields, then <strong>Update</strong>.</dd>
        <dt>Dashboard</dt>
        <dd>View aggregates and charts; optionally restrict by pickup date range.</dd>
        <dt>Docs</dt>
        <dd>This page — overview, setup, and usage.</dd>
    </dl>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
