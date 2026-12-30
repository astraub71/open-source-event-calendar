<?php

namespace Osec\Tests\Unit\App\Model;

use Osec\App\Model\Date\DT;
use Osec\App\Model\IcsImportExportParser;
use Osec\App\Model\PostTypeEvent\Event;
use Osec\Tests\Utilities\TestBase;

/**
 * Exporting an exception rule whose BYDAY has an ordinal ("2TU", "-1FR").
 *
 * The ordinal was dropped for every weekday, so a rule excluding e.g. the second
 * Tuesday of a month reached subscribers as one excluding every Tuesday.
 *
 * @group ics
 * @group recurrence
 */
class IcsExportExruleOrdinalTest extends TestBase
{
    /**
     * @dataProvider exception_rules
     *
     * @param  string  $exrule  Stored exception rule.
     * @param  string  $expected  Exported exception rule.
     */
    public function test_exported_exception_rule_keeps_the_ordinal(string $exrule, string $expected)
    {
        global $osec_app;

        $ics = IcsImportExportParser::factory($osec_app)->export([
            'events'                    => [$this->create_event($exrule)],
            'do_not_export_as_calendar' => false,
        ]);

        $this->assertStringContainsString("\r\nRRULE:FREQ=WEEKLY;BYDAY=TU,FR\r\n", $ics);
        $this->assertStringContainsString("\r\nEXRULE:{$expected}\r\n", $ics);
    }

    public static function exception_rules(): array
    {
        return [
            'second Tuesday'     => ['FREQ=MONTHLY;BYDAY=2TU', 'FREQ=MONTHLY;BYDAY=2TU'],
            'last Friday'        => ['FREQ=MONTHLY;BYDAY=-1FR', 'FREQ=MONTHLY;BYDAY=-1FR'],
            'explicit plus sign' => ['FREQ=MONTHLY;BYDAY=+2TU', 'FREQ=MONTHLY;BYDAY=+2TU'],
            'two digits'         => ['FREQ=YEARLY;BYDAY=20TU', 'FREQ=YEARLY;BYDAY=20TU'],
            'several ordinals'   => ['FREQ=MONTHLY;BYDAY=3FR,1TU', 'FREQ=MONTHLY;BYDAY=1TU,3FR'],
            'no ordinal'         => ['FREQ=WEEKLY;INTERVAL=2;BYDAY=TU', 'FREQ=WEEKLY;INTERVAL=2;BYDAY=TU'],
        ];
    }

    /**
     * @param  string  $exrule  Exception rule to store.
     *
     * @return Event Weekly event on Tuesdays and Fridays.
     */
    protected function create_event(string $exrule): Event
    {
        global $osec_app;

        $post_id = self::factory()->post->create([
            'post_type'  => OSEC_POST_TYPE,
            'post_title' => 'Weekly with exceptions',
        ]);

        return new Event(
            $osec_app,
            [
                'post_id'          => $post_id,
                'post'             => get_post($post_id),
                'start'            => new DT('2026-07-07 09:00:00', 'UTC'),
                'end'              => new DT('2026-07-07 10:00:00', 'UTC'),
                'allday'           => 0,
                'timezone_name'    => 'UTC',
                'recurrence_rules' => 'FREQ=WEEKLY;BYDAY=TU,FR',
                'recurrence_dates' => '',
                'exception_rules'  => $exrule,
                'exception_dates'  => '',
            ]
        );
    }
}
