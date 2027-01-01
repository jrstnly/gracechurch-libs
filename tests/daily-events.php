<?php
// Run with php tests/daily-events.php. No database or Composer setup required.
use GraceChurch\CCB\EventParser;

require_once dirname(__DIR__).'/src/CCB/EventParser.php';
date_default_timezone_set('America/Chicago');

// Exercise the installed parser without running its database constructor.
$parser = new ReflectionClass(EventParser::class);
$instance = $parser->newInstanceWithoutConstructor();
$expand = $parser->getMethod('findAllOccurances');
$event = (object) [
    'StartTime' => new DateTime('2027-01-01 09:15:00'),
    'EndTime' => new DateTime('2027-01-01 10:15:00'),
    'Occurrence' => new DateTime('2027-01-01 09:15:00'),
];
foreach ([
    [[], [1, 2, 3, 4]],
    [[2], [1, 3, 4]],
    [[1, 2, 4], [3]],
    [[1, 2, 3, 4, 5], []],
] as [$excluded, $expected]) {
    $event->Exceptions = array_map(fn($day) => sprintf('2027-01-%02d', $day), $excluded);
    $events = $expand->invoke($instance, new DateTime('2027-01-01'), new DateTime('2027-01-06'),
        $event, 'Every day', new DateTime('2027-01-04 10:15:00'));
    $days = array_map(fn($item) => (int) $item->StartTime->format('j'), $events);
    if ($days !== $expected) {
        throw new RuntimeException('Daily recurrence returned unexpected dates for '.json_encode($excluded));
    }
    foreach ($events as $item) {
        if ($item->Occurrence != $item->StartTime) {
            throw new RuntimeException('Check-in occurrence differs from the scheduled start.');
        }
    }
}
echo "PASS daily exceptions, series boundary and occurrence timestamps\n";
