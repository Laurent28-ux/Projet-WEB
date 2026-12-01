<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($opts['title']) ?></title>
  <link href="<?= e($opts['fonts']) ?>" rel="stylesheet">
<?php if ($opts['fa']): ?>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<?php endif; ?>
<?php if ($opts['site_css']): ?>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<?php endif; ?>
<?php foreach ($opts['styles'] as $css): ?>
  <link rel="stylesheet" href="<?= asset($css) ?>">
<?php endforeach; ?>
<?php if ($opts['head']) { require $dossier . $opts['head'] . '.php'; } ?>
</head>
<body>
