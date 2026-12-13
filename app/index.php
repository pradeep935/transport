<?php
$pageTitle = 'Wheeltrack | Full Workflow';
$assetRoot = '../';
require __DIR__ . '/../includes/header.php';

$h = fn($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$sections = [
    'Manufacturer / Supplier' => [
        'Register & Login' => '../manufacturer/register.php', 'Home' => 'manufacturer/home.php', 'Create Load' => 'manufacturer/create-load.php',
        'Loads & Bids' => 'manufacturer/loads.php?tab=bids', 'Track' => 'manufacturer/track.php', 'Trips' => 'manufacturer/trips.php',
        'Messages' => 'manufacturer/messages.php', 'Analytics' => 'manufacturer/analytics.php', 'Payment & Invoice' => 'manufacturer/payments.php', 'Community' => 'manufacturer/community.php',
    ],
    'Transporter' => [
        'Register' => '../transporter/register.php', 'Home' => 'transporter/home.php', 'Post Truck' => 'transporter/post-truck.php', 'Available Loads' => 'transporter/loads.php',
        'My Bids' => 'transporter/loads.php?tab=bids', 'Accepted / Won' => 'transporter/loads.php?tab=won', 'Track' => 'transporter/track.php', 'Fleet' => 'transporter/fleet.php',
        'Trips' => 'transporter/trips.php', 'Messages' => 'transporter/messages.php', 'Analytics' => 'transporter/analytics.php', 'Payment & Invoice' => 'transporter/payments.php', 'Community' => 'transporter/community.php',
    ],
    'Driver' => [
        'Register' => '../driver/mobile.php', 'Login' => '../login.php', 'Dashboard' => '../driver/owner/dashboard.php', 'Alerts & Feed' => 'driver/home.php', 'Loads' => 'driver/loads.php', 'Track' => 'driver/track.php',
        'Trips' => 'driver/trips.php', 'Messages' => 'driver/messages.php', 'Payment & Invoice' => 'driver/payments.php', 'Community' => 'driver/community.php',
    ],
];
?>
    <link rel="stylesheet" href="../assets/css/workspace.css?v=<?= @filemtime(__DIR__ . '/../assets/css/workspace.css') ?>">
    <main class="op-hub">
      <h1>Wheeltrack – Full Workflow (Mockup)</h1>
      <section class="db-card">
        <h2>End-to-end load flow</h2>
        <ol>
          <li><a href="manufacturer/create-load.php">Manufacturer posts a load</a></li>
          <li><a href="transporter/loads.php">Transporter</a> or <a href="driver/loads.php">driver</a> bids on it</li>
          <li><a href="manufacturer/loads.php?tab=bids">Manufacturer accepts one bid</a></li>
          <li><a href="transporter/loads.php?tab=won">Start assignment: vehicle, driver, consent, OTP, advance, e-way bill, start trip</a></li>
          <li><a href="transporter/track.php">Track the trip and mark it delivered</a></li>
          <li><a href="transporter/trips.php?tab=completed">Upload POD, which raises the invoice</a></li>
          <li><a href="manufacturer/payments.php?tab=Pending">Payment and invoice</a></li>
        </ol>
        <p><small>Sample data only, kept in this browser. Use “Demo view” at the top of any screen to switch between the three roles.</small></p>
      </section>
<?php foreach ($sections as $name => $links): ?>
      <section class="db-card">
        <h2><?= $h($name) ?></h2>
        <div class="links"><?php foreach ($links as $label => $url): ?><a href="<?= $h($url) ?>"><?= $h($label) ?></a><?php endforeach; ?></div>
      </section>
<?php endforeach; ?>
    </main>
  </body>
</html>
