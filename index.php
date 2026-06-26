<?php
require_once __DIR__ . '/functions.php';

$voltage = '';
$current = '';
$rate    = '';

$power     = null;
$dailyRows = [];
$dailyTotal = null;
$maxTotal  = 0;
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $voltage = $_POST['voltage'] ?? '';
    $current = $_POST['current'] ?? '';
    $rate    = $_POST['rate'] ?? '';

    if (!is_numeric($voltage) || $voltage <= 0) {
        $errors[] = 'Voltage must be a positive number.';
    }
    if (!is_numeric($current) || $current <= 0) {
        $errors[] = 'Current must be a positive number.';
    }
    if (!is_numeric($rate) || $rate <= 0) {
        $errors[] = 'Current rate must be a positive number.';
    }

    if (empty($errors)) {
        $voltage = (float) $voltage;
        $current = (float) $current;
        $rate    = (float) $rate;

        $power      = calculatePower($voltage, $current);
        $dailyRows  = buildHourlyTable($voltage, $current, $rate);
        $dailyTotal = end($dailyRows)['total'];

        foreach ($dailyRows as $row) {
            if ($row['total'] > $maxTotal) {
                $maxTotal = $row['total'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Electricity Rate Calculator</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root{
    --bg: #11151c;
    --panel: #1a212c;
    --panel-raised: #212a37;
    --line: #2c3645;
    --text: #e9edf3;
    --muted: #8893a3;
    --amber: #f2b94a;
    --amber-soft: rgba(242,185,74,0.14);
    --cyan: #4fd6e0;
    --radius: 14px;
  }

  *{ box-sizing: border-box; }

  body{
    margin:0;
    background: radial-gradient(circle at 20% -10%, #1c2330 0%, var(--bg) 55%);
    color: var(--text);
    font-family: 'Inter', system-ui, sans-serif;
    min-height: 100vh;
    padding: 56px 20px;
  }

  .wrap{ max-width: 600px; margin: 0 auto; }

  h1{
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
    font-size: 28px;
    letter-spacing: -0.01em;
    margin: 0 0 28px;
  }

  .panel{
    background: var(--panel);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    padding: 28px;
    margin-bottom: 22px;
  }

  .field-row{
    display:grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 14px;
    margin-bottom: 22px;
  }
  .field label{
    display:block;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
  }
  .field input{
    width:100%;
    background: var(--bg);
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 12px 14px;
    color: var(--text);
    font-family: 'JetBrains Mono', monospace;
    font-size: 16px;
    transition: border-color .15s ease, box-shadow .15s ease;
  }
  .field input:focus{
    outline: none;
    border-color: var(--amber);
    box-shadow: 0 0 0 3px var(--amber-soft);
  }
  .field .hint{
    font-size: 11.5px;
    color: var(--muted);
    margin-top: 6px;
  }

  .btn{
    width:100%;
    background: var(--amber);
    color: #1a1408;
    border: none;
    border-radius: 10px;
    padding: 14px;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 600;
    font-size: 15px;
    letter-spacing: 0.02em;
    cursor: pointer;
    transition: transform .12s ease, box-shadow .12s ease;
  }
  .btn:hover{ box-shadow: 0 8px 22px rgba(242,185,74,0.25); transform: translateY(-1px); }
  .btn:active{ transform: translateY(0); }

  .alert{
    background: rgba(230,104,95,0.1);
    border: 1px solid rgba(230,104,95,0.35);
    color: #f3b3ad;
    border-radius: 10px;
    padding: 14px 16px;
    margin-bottom: 18px;
    font-size: 14px;
  }
  .alert ul{ margin: 0; padding-left: 18px; }

  .readout-grid{
    display:grid;
    grid-template-columns: 1fr 1fr;
    gap: 1px;
    background: var(--line);
    border-radius: 10px;
    overflow: hidden;
  }
  .readout{ background: var(--panel-raised); padding: 18px 16px; }
  .readout .label{
    font-size: 11px;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
  }
  .readout .value{
    font-family: 'JetBrains Mono', monospace;
    font-size: 22px;
    font-weight: 600;
    color: var(--amber);
  }

  table{
    width:100%;
    border-collapse: collapse;
    font-family: 'JetBrains Mono', monospace;
    font-size: 13px;
  }
  thead th{
    text-align: left;
    font-size: 11px;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
    font-weight: 600;
    padding: 0 10px 12px;
    border-bottom: 1px solid var(--line);
  }
  tbody td{
    padding: 9px 10px;
    border-bottom: 1px solid var(--line);
    color: var(--text);
  }
  tbody tr:last-child td{ border-bottom: none; }
  tbody tr:hover{ background: rgba(255,255,255,0.02); }
  td.num{ text-align:right; color: var(--muted); }
  td.bar-cell{ width: 36%; }

  .bar-track{ background: var(--bg); border-radius: 4px; height: 8px; overflow: hidden; }
  .bar-fill{ height: 100%; background: linear-gradient(90deg, var(--cyan), var(--amber)); border-radius: 4px; }

  .panel-title{
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 600;
    font-size: 15px;
    margin: 0 0 18px;
  }

  @media (max-width: 480px){
    .field-row{ grid-template-columns: 1fr; }
    .readout-grid{ grid-template-columns: 1fr; }
    td.bar-cell{ display:none; }
  }
</style>
</head>
<body>
<div class="wrap">

  <h1>Calculate</h1>

  <form method="post" action="" class="panel">
    <?php if (!empty($errors)): ?>
      <div class="alert">
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="field-row">
      <div class="field">
        <label for="voltage">Voltage</label>
        <input type="number" step="any" id="voltage" name="voltage" placeholder="0.00"
               value="<?= htmlspecialchars($voltage) ?>" required>
        <div class="hint">Volts (V)</div>
      </div>
      <div class="field">
        <label for="current">Current</label>
        <input type="number" step="any" id="current" name="current" placeholder="0.00"
               value="<?= htmlspecialchars($current) ?>" required>
        <div class="hint">Ampere (A)</div>
      </div>
      <div class="field">
        <label for="rate">Current Rate</label>
        <input type="number" step="any" id="rate" name="rate" placeholder="0.00"
               value="<?= htmlspecialchars($rate) ?>" required>
        <div class="hint">sen/kWh</div>
      </div>
    </div>

    <button type="submit" class="btn">Calculate</button>
  </form>

  <?php if ($power !== null): ?>
    <div class="panel">
      <div class="readout-grid">
        <div class="readout">
          <div class="label">Power</div>
          <div class="value"><?= number_format($power / 1000, 5) ?> kW</div>
        </div>
        <div class="readout">
          <div class="label">Rate</div>
          <div class="value"><?= number_format($rate / 100, 3) ?> RM</div>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-title">Hourly Breakdown</div>
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Hour</th>
            <th>Energy (kWh)</th>
            <th class="bar-cell"></th>
            <th style="text-align:right">Total (RM)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dailyRows as $i => $row): ?>
            <?php $pct = $maxTotal > 0 ? round(($row['total'] / $maxTotal) * 100) : 0; ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><?= $row['hour'] ?></td>
              <td><?= number_format($row['energy'], 5) ?></td>
              <td class="bar-cell">
                <div class="bar-track"><div class="bar-fill" style="width: <?= $pct ?>%"></div></div>
              </td>
              <td class="num">RM <?= number_format($row['total'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

</div>
</body>
</html>