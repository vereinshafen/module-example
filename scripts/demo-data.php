<?php

// Stores the demo data of the module (all invented). scripts/demo of the core pipes it into the
// running app container after the data of the core:
// docker compose exec -T app php < scripts/demo-data.php

use Vereinshafen\Access\Entity\Role;
use Vereinshafen\Area\Entity\Area;
use Vereinshafen\Example\Entity\Note;
use Vereinshafen\Kernel;

// Like the demo data of the core: the kernel may send headers, so it runs behind a buffer.
ob_start();
require '/app/vendor/autoload.php';

$kernel = new Kernel('prod', false);
$kernel->boot();
$entityManager = $kernel->getContainer()->get('doctrine')->getManager();

$areas = $entityManager->getRepository(Area::class);
$youth = $areas->findOneBy(['name' => 'Jugend']);
$summerFest = $areas->findOneBy(['name' => 'Sommerfest']);
$archived = $areas->findOneBy(['archived' => true]);
$role = $entityManager->getRepository(Role::class)->findOneBy(['name' => 'Jugendleitung']);
if ($youth === null || $summerFest === null || $archived === null || $role === null) {
    fwrite(STDERR, "The data of the core lacks \"Jugend\", \"Sommerfest\", an archived area or the role.\n");
    exit(1);
}

$notes = [
    [$youth, 'Zeltlager: Anmeldungen bis Ende des Monats sammeln.', '-6 days'],
    [$youth, 'Neue Spiele für den Gruppenabend besorgen.', '-2 days'],
    [$summerFest, 'Bierzeltgarnituren beim Bauhof anfragen.', '-5 days'],
    [$summerFest, 'Helferliste für den Aufbau herumgeben.', '-1 day'],
    [$archived, 'Abrechnung ist abgeschlossen, Belege sind abgelegt.', '-4 days']
];
foreach ($notes as [$area, $text, $age]) {
    $entityManager->persist(new Note($area, $text, new DateTimeImmutable($age)));
}
$role->setRights(array_values(array_unique([...$role->getRights(), 'example.notes'])));
$entityManager->flush();

ob_end_clean();
