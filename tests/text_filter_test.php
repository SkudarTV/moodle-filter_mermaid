<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace filter_mermaid;

/**
 * Tests for the Mermaid filter.
 *
 * @package   filter_mermaid
 * @copyright 2026 Lukas OTERO--MELEDO
 * @license   https://www.gnu.org/licenses/gpl-3.0.en.html
 */
#[\PHPUnit\Framework\Attributes\CoversClass(text_filter::class)]
final class text_filter_test extends \advanced_testcase {
    /**
     * Run the filter on some text.
     *
     * @param string $text
     * @return string
     */
    private function filter(string $text): string {
        $filter = new text_filter(\core\context\system::instance(), []);
        return $filter->filter($text);
    }

    /**
     * Text without a diagram is left alone.
     */
    public function test_plain_text_is_unchanged(): void {
        $this->assertSame('Hello', $this->filter('Hello'));
    }

    /**
     * Tags are converted, and HTML inside them is removed.
     */
    public function test_diagram_is_converted(): void {
        $result = $this->filter('[mermaid]graph TD<br>A--&gt;B<script>x</script>[/mermaid]');
        $this->assertStringContainsString("<pre class=\"filter_mermaid\">graph TD\nA--&gt;Bx</pre>", $result);
    }

    /**
     * Several diagrams in one text load the library once.
     */
    public function test_script_is_added_once(): void {
        $result = $this->filter('[mermaid]a[/mermaid] [mermaid]b[/mermaid]');
        $this->assertSame(2, substr_count($result, '<pre class="filter_mermaid">'));
        $this->assertSame(1, substr_count($result, 'mermaid.min.js'));
    }

    /**
     * The bundled file exists and matches the declared version.
     */
    public function test_bundled_version_matches(): void {
        $library = simplexml_load_file(__DIR__ . '/../thirdpartylibs.xml')->library;
        $file = __DIR__ . '/../' . $library->location;
        $this->assertFileExists($file);
        $this->assertStringContainsString('"' . $library->version . '"', file_get_contents($file));
    }

    /**
     * The setting switches Mermaid to its strictest level.
     */
    public function test_block_external_setting(): void {
        $this->resetAfterTest();
        $this->assertStringContainsString("securityLevel: 'strict' ", $this->filter('[mermaid]a[/mermaid]'));

        set_config('blockexternal', 1, 'filter_mermaid');
        $this->assertStringContainsString("securityLevel: 'stricter' ", $this->filter('[mermaid]a[/mermaid]'));
    }
}
