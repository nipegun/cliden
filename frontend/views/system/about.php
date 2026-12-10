<section class="card">
  <h1><?= fEscape($fT('menu_about')) ?></h1>
  <div class="table-wrap">
    <table>
      <tbody>
        <tr><th>CliDen</th><td>v<?= fEscape((string)$dData['version']) ?></td></tr>
        <tr><th>PHP</th><td><?= fEscape((string)$dData['php']) ?></td></tr>
        <tr><th>MariaDB</th><td><?= fEscape((string)$dData['mariadb']) ?></td></tr>
        <tr><th>Core migrations</th><td><?= (int)$dData['migrations'] ?></td></tr>
        <tr><th>Installed modules</th><td><?= count($dData['modules']) ?></td></tr>
        <tr><th>Core repository</th><td>https://github.com/nipegun/cliden</td></tr>
        <tr><th>Modules repository</th><td>https://github.com/nipegun/cliden-modules</td></tr>
      </tbody>
    </table>
  </div>
</section>
