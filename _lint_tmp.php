<?php
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS));
$n = 0; $bad = 0;
foreach ($it as $f) {
  if (!$f->isFile()) continue;
  $p = $f->getPathname();
  if (substr($p, -4) !== '.php') continue;
  if (strpos($p, 'node_modules') !== false) continue;
  $n++;
  $o = shell_exec('C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe -l ' . escapeshellarg($p) . ' 2>&1');
  if (strpos($o, 'No syntax errors') === false) { $bad++; echo $o; }
}
echo "FILES=$n ERRORS=$bad\n";
