<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace tool_fileredact;

use tool_fileredact\local\pdf;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/compatibility_trait.php');

/**
 * Defines names of plugin types and some strings used at the plugin managment
 *
 * @package   tool_fileredact
 * @covers    \tool_fileredact\classes\local\pdf\flatten
 * @author    Kevin Pham <kevinpham@catalyst-au.net>
 * @copyright Catalyst IT, 2022
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tool_fileredact_pdf_flatten_test extends \advanced_testcase {
    use compatibility_trait;

    /**
     * Check and ensure the fixture file has the markers we're testing for.
     */
    public function test_fixture_has_js_markers(): void {
        $pathname = __DIR__ . '/fixtures/js-link.pdf';

        // Ensure example pdf DOES contain javascript markers.
        exec('strings ' . $pathname, $output);
        $output = implode($output);
        $this->compatible_assert_string_contains_string('/JavaScript', $output);
        $this->compatible_assert_string_contains_string('/JS', $output);
    }

    /**
     * Test to ensure the pdf comes out flattened, and contain no JS markers.
     *
     * @dataProvider quality_provider
     * @param string|false $quality Quality setting, or false for an unset setting.
     */
    public function test_flattening_removes_js_markers($quality): void {
        $this->resetAfterTest();
        if ($quality === false) {
            unset_config('pdfquality', 'tool_fileredact');
        } else {
            set_config('pdfquality', $quality, 'tool_fileredact');
        }
        $pathname = $this->get_copy_of(__DIR__ . '/fixtures/js-link.pdf');

        // Convert example PDF.
        (new pdf\flatten())->run((object) ['filename' => 'test.pdf'], ['pathname' => $pathname]);

        // Ensure the final pdf does NOT contain javascript markers, thus indicating it was flattened.
        exec('strings ' . $pathname, $output);
        $output = implode($output);
        $this->compatible_assert_string_not_contains_string('/JavaScript', $output);
        $this->compatible_assert_string_not_contains_string('/JS', $output);
    }

    /**
     * Quality settings accepted by the PDF flattener.
     *
     * @return array
     */
    public static function quality_provider(): array {
        return [
            'unset' => [false],
            'default' => ['default'],
            '150 dpi' => ['150'],
            '225 dpi' => ['225'],
            '300 dpi' => ['300'],
        ];
    }

    /**
     * Quality choices use the corresponding localized setting labels.
     */
    public function test_quality_labels(): void {
        foreach (pdf\quality::cases() as $quality) {
            $this->assertSame(
                get_string('pdfquality:' . $quality->value, 'tool_fileredact'),
                $quality->label()
            );
        }
    }

    /**
     * Verify the selected quality changes both Ghostscript stages.
     */
    public function test_quality_command(): void {
        global $CFG;

        $this->resetAfterTest();
        $CFG->pathtogs = '/path with spaces/gs';
        $method = new \ReflectionMethod(pdf\flatten::class, 'get_gs_command');
        $method->setAccessible(true);
        $intermediate = escapeshellarg(get_request_storage_directory() . '/pdftemp');
        $prefix = "'/path with spaces/gs' -sDEVICE=ps2write";
        $shared = '-dSAFER -dBATCH -dNOPAUSE';
        $firstoutput = " -sOutputFile=$intermediate '/source file.pdf'";
        $second = " && '/path with spaces/gs' -sDEVICE=pdfwrite $shared";
        $secondoutput = " -sOutputFile='/destination file.pdf' $intermediate";

        unset_config('pdfquality', 'tool_fileredact');
        $default = "$prefix $shared$firstoutput$second$secondoutput";
        $this->assertSame($default, $method->invoke(new pdf\flatten(), '/source file.pdf', '/destination file.pdf'));
        set_config('pdfquality', 'default', 'tool_fileredact');
        $this->assertSame($default, $method->invoke(new pdf\flatten(), '/source file.pdf', '/destination file.pdf'));

        foreach (['150' => 300, '225' => 450, '300' => 600] as $resolution => $mono) {
            set_config('pdfquality', $resolution, 'tool_fileredact');
            $imageflags = " -dDownsampleColorImages=true -dColorImageResolution=$resolution"
                . " -dDownsampleGrayImages=true -dGrayImageResolution=$resolution"
                . " -dDownsampleMonoImages=true -dMonoImageResolution=$mono";
            $expected = "$prefix -r$resolution $shared$firstoutput$second$imageflags$secondoutput";
            $this->assertSame($expected, $method->invoke(new pdf\flatten(), '/source file.pdf', '/destination file.pdf'));
        }
    }

    /**
     * Reject invalid settings instead of passing them to the shell.
     */
    public function test_invalid_quality(): void {
        $this->resetAfterTest();
        set_config('pdfquality', 'invalid', 'tool_fileredact');
        $method = new \ReflectionMethod(pdf\flatten::class, 'get_gs_command');
        $method->setAccessible(true);
        $this->expectException(\coding_exception::class);
        $method->invoke(new pdf\flatten(), '/source.pdf', '/destination.pdf');
    }

    /**
     * Returns a copy of a file to allow for temporary operations on said file without affecting original.
     *
     * @param  string $filepath to file to copy
     * @return string path to copied file
     */
    private function get_copy_of(string $filepath) {
        $filename = basename($filepath);
        $temparea = make_request_directory();
        $tmppath = $temparea . DIRECTORY_SEPARATOR . $filename;
        copy($filepath, $tmppath);

        return $tmppath;
    }
}
