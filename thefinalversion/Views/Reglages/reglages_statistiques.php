<?php

$d = $reglageStats;
$station = $d['station'];
$rows = $d['rows'];

$fmt = static fn($v) => $v === null
    ? 'Non disponible'
    : number_format((float)$v, 1, ',', ' ');

$base = [
    'action' => 'station_history',
    'id' => (int)$station['id'],
    'period' => $d['period'],
    'from' => $d['from']->format('Y-m-d'),
    'to' => $d['to']->format('Y-m-d')
];

$labels = [
    '24' => 'Dernières 24 heures',
    '48' => 'Dernières 48 heures',
    '7' => '7 derniers jours',
    '30' => '30 derniers jours',
    'custom' => 'Personnalisée'
];
?>

<link rel="stylesheet" href="Views/Utilisateur/assets/reglages-statistiques.css"><script defer src="Views/Utilisateur/assets/reglages-statistiques.js"></script>

<h1>Historique et statistiques</h1>
<p><?= e($station['nom']) ?> · Gestion des réglages</p>


<section class="rs-panel">
    <form method="get" class="rs-form">
        <input type="hidden" name="action" value="station_history">

        <label>
            Station
            <select name="id">
                <?php foreach ($d['stations'] as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"
                        <?= (int)$s['id'] === (int)$station['id'] ? 'selected' : '' ?>><?= e($s['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Période
            <select name="period">
                <?php foreach ($labels as $k => $v): ?>
                    <option value="<?= e($k) ?>"
                        <?= (string)$k === $d['period'] ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Du
            <input type="date" name="from" value="<?= e($base['from']) ?>" max="<?= date('Y-m-d') ?>">
        </label>

        <label>
            Au
            <input type="date" name="to" value="<?= e($base['to']) ?>" max="<?= date('Y-m-d') ?>">
        </label>

        <button class="rs-btn" type="submit">Appliquer</button>
        <a class="rs-btn" href="index.php?<?= e(http_build_query($base + ['export' => 'csv'])) ?>">Exporter CSV</a>
    </form>

    <p class="rs-note">Période : <?= e($d['from']->format('d/m/Y H:i')) ?> – <?= e($d['to']->format('d/m/Y H:i')) ?> · Tunisie</p>

    <?php if (($_GET['period'] ?? '') === 'custom' && $d['period'] !== 'custom'): ?>
        <p class="rs-note" role="alert">Période invalide. Sélectionnez des dates dans les 90 derniers jours.</p>
    <?php endif; ?>

    <p class="rs-note">
        <?php if ($station['source'] === 'iot'): ?>
            Capteur IoT
        <?php else: ?>
            Météo extérieure · <a href="https://open-meteo.com/" rel="noopener noreferrer" target="_blank">Open-Meteo</a> · <a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener noreferrer" target="_blank">CC BY 4.0</a>
            <?php if (strpos($d['source'], 'indisponible') !== false): ?>
                · Relevés locaux
            <?php endif; ?>
        <?php endif; ?>
        · <?= count($rows) ?> relevé(s)
    </p>

    <div class="rs-grid">
        <?php foreach (['temperature' => ['Température', '°C'], 'humidite' => ['Humidité', '%']] as $field => $spec): ?>
            <?php foreach (['avg' => 'moyenne', 'min' => 'minimale', 'max' => 'maximale'] as $k => $lab): ?>
                <div class="rs-card">
                    <small><?= e($spec[0] . ' ' . $lab) ?></small>
                    <strong><?= e($fmt($d[$field][$k])) ?><?= $d[$field][$k] !== null ? ' ' . e($spec[1]) : '' ?></strong>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>

    <?php if ($rows): ?>
        <?php $latest = $rows[count($rows) - 1]; ?>
        <p>Dernier relevé : <b><?= e($fmt($latest['temperature'])) ?> °C · <?= e($fmt($latest['humidite'])) ?> %</b> (<?= e($latest['date']) ?>)</p>
    <?php endif; ?>
</section>


<?php foreach (['temperature' => ['Température (°C)', '#087f91', 5], 'humidite' => ['Humidité (%)', '#268eb9', 10]] as $field => $spec): ?>
    <section class="rs-panel">
        <h2><?= e($spec[0]) ?></h2>

        <?php if (!$rows): ?>
            <p>Aucune donnée disponible pour cette période.</p>
        <?php else:
            
            $step = $spec[2];
            $lo = $field === 'humidite' ? 0 : floor($d[$field]['min'] / $step) * $step - $step;
            $hi = $field === 'humidite' ? 100 : ceil($d[$field]['max'] / $step) * $step + $step;
            $range = max(1, $hi - $lo);
            $start = $d['from']->getTimestamp();
            $end = $d['to']->getTimestamp();
            $span = max(1, $end - $start);
            $points = [];
            $segments = [];
            $last = null;

            
            foreach ($rows as $r) {
                $ts = strtotime($r['date']);
                $x = 58 + ($ts - $start) / $span * 840;
                $y = 225 - ($r[$field] - $lo) / $range * 200;

                
                if ($last !== null && $ts - $last > 5400 && $points) {
                    $segments[] = $points;
                    $points = [];
                }

                $points[] = [$x, $y, $r];
                $last = $ts;
            }

            if ($points) $segments[] = $points;
        ?>
            <svg class="rs-chart" viewBox="0 0 920 265" role="img" aria-label="<?= e($spec[0]) ?>">
                <?php for ($i = 0; $i <= 5; $i++): ?>
                    <?php $y = 225 - 40 * $i; ?>
                    <path d="M58 <?= $y ?> H898" stroke="#dbe7ed"/>
                    <text x="48" y="<?= $y + 4 ?>" text-anchor="end" font-size="12"><?= e($fmt($lo + $range * $i / 5)) ?></text>
                <?php endfor; ?>

                <path d="M58 25 V225 H898" fill="none" stroke="#7c98a5"/>

                <?php foreach ($segments as $segment): ?>
                    <polyline fill="none" stroke="<?= $spec[1] ?>" stroke-width="2.5"
                        points="<?php foreach ($segment as $pt) echo round($pt[0], 2) . ',' . round($pt[1], 2) . ' '; ?>"/>

                    <?php foreach ($segment as $pt): ?>
                        <circle cx="<?= round($pt[0], 2) ?>" cy="<?= round($pt[1], 2) ?>"
                            r="<?= count($rows) > 100 ? 1.5 : 3 ?>" fill="<?= $spec[1] ?>">
                            <title><?= e($pt[2]['date'] . ' : ' . $fmt($pt[2][$field])) ?></title>
                        </circle>
                    <?php endforeach; ?>
                <?php endforeach; ?>

                <?php for ($i = 0; $i <= 4; $i++): ?>
                    <?php $x = 58 + 210 * $i; ?>
                    <text x="<?= $x ?>" y="247" text-anchor="<?= $i === 0 ? 'start' : ($i === 4 ? 'end' : 'middle') ?>" font-size="11"><?= e(date($span > 172800 ? 'd/m H:i' : 'H:i', (int)($start + $span * $i / 4))) ?></text>
                <?php endfor; ?>
            </svg>

            <?php if (count($rows) === 1): ?>
                <p class="rs-note">Un seul relevé disponible.</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php endforeach; ?>


<section class="rs-panel">
    <h2>Activité thermique</h2>

    <?php
    $cl = [
        'heat' => ['Chauffage', '#e48939'],
        'cool' => ['Climatisation', '#268eb9'],
        'idle' => ['Aucune activation', '#8198a5']
    ];
    $total = 0;
    foreach ($cl as $k => $s) $total += (int)$d['counts'][$k];
    ?>

    <?php if ($total): ?>
        <svg viewBox="0 0 160 160" width="150" height="150" role="img"
            aria-label="Répartition des commandes renseignées" class="rs-donut">
            <circle cx="80" cy="80" r="60" fill="none" stroke="#e1eaf0" stroke-width="20"/>

            <?php
            $offset = 0;
            foreach ($cl as $k => $s):
                $pct = 100 * (int)$d['counts'][$k] / $total;
                if ($pct > 0):
            ?>
                    <circle cx="80" cy="80" r="60" fill="none" stroke="<?= e($s[1]) ?>"
                        stroke-width="20" pathLength="100"
                        stroke-dasharray="<?= $pct ?> <?= 100 - $pct ?>"
                        stroke-dashoffset="<?= -$offset ?>" transform="rotate(-90 80 80)"/>
                    <title><?= e($s[0] . ' : ' . $fmt($pct) . ' %') ?></title>
                <?php endif; ?>
                <?php $offset += $pct; ?>
            <?php endforeach; ?>

            <text x="80" y="87" text-anchor="middle" font-size="24" fill="#12354a"><?= $total ?></text>
        </svg>
    <?php endif; ?>

    <div class="rs-grid">
        <?php foreach ($cl as $k => $s): ?>
            <div class="rs-card rs-color-card" data-color="<?= e($s[1]) ?>">
                <small><?= e($s[0]) ?></small>
                <strong><?= (int)$d['counts'][$k] ?></strong>
                <small><?= $total ? e($fmt(100 * $d['counts'][$k] / $total)) . ' %' : '—' ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</section>


<section class="rs-panel">
    <h2>Comparaison de toutes les stations</h2>
    <div class="rs-table">
        <table>
            <thead>
                <tr>
                    <th>Station</th>
                    <th>Température moyenne</th>
                    <th>Humidité moyenne</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($d['comparison'] as $s): ?>
                    <tr>
                        <td><a href="index.php?<?= e(http_build_query(array_replace($base, ['id' => (int)$s['id']]))) ?>"><?= e($s['nom']) ?></a></td>
                        <td><?= e($fmt($s['t'])) ?><?= $s['t'] !== null ? ' °C' : '' ?></td>
                        <td><?= e($fmt($s['h'])) ?><?= $s['h'] !== null ? ' %' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>


<section class="rs-panel">
    <h2>Détail des valeurs</h2>
    <div class="rs-table">
        <table>
            <thead>
                <tr>
                    <th>Date / heure</th>
                    <th>Température</th>
                    <th>Humidité</th>
                    <th>Source</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_reverse($rows) as $r): ?>
                    <tr>
                        <td><?= e($r['date']) ?></td>
                        <td><?= e($fmt($r['temperature'])) ?> °C</td>
                        <td><?= e($fmt($r['humidite'])) ?> %</td>
                        <td><?= e($r['origine']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!$rows): ?>
        <p>Aucune valeur.</p>
    <?php endif; ?>
</section>

<a class="rs-btn" href="index.php?action=reglages">Retour aux réglages</a>
