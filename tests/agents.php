<?php
// AGENTS.md et llms.txt suivent le code : ce sont les fichiers que lisent les agents de code des clients.
// Un appel public ajouté à ce paquet ou au paquet des comptes et oublié dans AGENTS.md échoue ici.

declare(strict_types=1);

$roots = [
    'Technas\\Accounts\\' => [__DIR__ . '/../vendor/technas/accounts/src/', __DIR__ . '/../../technas-accounts-php/src/'],
    'TechnasPay\\' => [__DIR__ . '/../vendor/technas/pay/src/', __DIR__ . '/../../technas-pay-php/src/'],
    'Technas\\' => [__DIR__ . '/../src/'],
];
spl_autoload_register(static function (string $class) use ($roots): void {
    foreach ($roots as $prefix => $dirs) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }
        foreach ($dirs as $dir) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
                return;
            }
        }
    }
});

$count = 0;
$check = static function (bool $ok, string $what) use (&$count): void {
    $count++;
    if (!$ok) {
        fwrite(STDERR, "FAILED: $what\n");
        exit(1);
    }
};

$groups = [
    '$t->pay->payments->' => Technas\Pay\Payments::class, '$t->pay->refunds->' => Technas\Pay\Refunds::class,
    '$t->pay->balance->' => Technas\Pay\Balance::class, '$t->pay->webhooks->' => Technas\Pay\Webhooks::class,
    '$t->accounts->users->' => Technas\Accounts\Users::class, '$t->accounts->roles->' => Technas\Accounts\Roles::class,
    '$t->accounts->tokens->' => Technas\Accounts\Tokens::class,
];
$calls = ['$t->accounts->config(', '$t->pay->client'];
foreach ($groups as $prefix => $class) {
    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if (!str_starts_with($method->getName(), '__')) {
            $calls[] = $prefix . $method->getName() . '(';
        }
    }
}
$check(count($calls) >= 23 && in_array('$t->pay->payments->create(', $calls, true) && in_array('$t->accounts->users->setRoles(', $calls, true), 'the guard sees the public calls');

$root = dirname(__DIR__);
foreach (['AGENTS.md', 'llms.txt'] as $file) {
    $text = (string) file_get_contents($root . '/' . $file);
    foreach ($calls as $call) {
        $check(str_contains($text, $call), "$file names $call");
    }
    $check(str_contains($text, 'technas/technas:^0.1'), "$file says how to install");
    $check(str_contains($text, 'WhatsApp') && str_contains($text, 'appels téléphoniques'), "$file says what is not in the package");
}
$agents = (string) file_get_contents($root . '/AGENTS.md');
$check(preg_match_all('/^\| [1-4] \|/m', $agents) === 4, 'four needs, each with what works in test');
$check(str_contains($agents, 'payment.completed'), 'paid only on the signed notice');

echo "OK ($count checks)\n";
