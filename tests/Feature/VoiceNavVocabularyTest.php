<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The voice-navigation vocabulary lives in resources/js/voice-nav.js; run its pure interpreter through Node. */
class VoiceNavVocabularyTest extends TestCase
{
    public function test_every_menu_and_language_can_be_spoken_in_all_five_languages(): void
    {
        $node = trim((string) shell_exec('command -v node'));
        if ($node === '') {
            $this->markTestSkipped('node is not installed');
        }

        $script = <<<'JS'
import { interpret } from '__NAV__';
globalThis.document = { querySelector: () => null, querySelectorAll: () => [] };
const cases = {
  'spaces': 'spaces', 'ruang acara': 'spaces', 'イベントスペース': 'spaces', 'พื้นที่จัดงาน': 'spaces', '活動空間': 'spaces',
  'facilities': 'facilities', 'fasilitas': 'facilities', '設施與服務': 'facilities', 'สิ่งอำนวยความสะดวก': 'facilities',
  '場地資訊': 'info', 'ข้อมูลสถานที่': 'info',
  'plan my event': 'reservation', 'イベントを計画する': 'reservation', 'วางแผนงาน': 'reservation', '規劃活動': 'reservation',
  'talk to the team': 'staff', 'tim event': 'staff', 'ทีมงานอีเวนต์': 'staff', '活動團隊': 'staff',
};
const out = {};
for (const [text, key] of Object.entries(cases)) { const r = interpret(text); out[text] = r && r.type === 'menu' ? r.key : null; }
const langs = { 'english': 'en', '繁體中文': 'zh', 'ภาษาไทย': 'th', 'bahasa indonesia': 'id', '日本語': 'ja' };
for (const [text] of Object.entries(langs)) { const r = interpret(text); out[text] = r && r.type === 'lang' ? r.code : null; }
out['how much is the space for 100 guests?'] = interpret('how much is the space for 100 guests?');
console.log(JSON.stringify({ cases, langs, out }));
JS;

        $file = tempnam(sys_get_temp_dir(), 'nav').'.mjs';
        file_put_contents($file, str_replace('__NAV__', 'file://'.resource_path('js/voice-nav.js'), $script));
        $json = shell_exec('cd '.escapeshellarg(base_path()).' && '.escapeshellarg($node).' '.escapeshellarg($file).' 2>&1');
        @unlink($file);

        $result = json_decode((string) $json, true);
        $this->assertIsArray($result, 'node output: '.$json);

        foreach ($result['cases'] as $text => $expected) {
            if ($expected !== null) {
                $this->assertSame($expected, $result['out'][$text], "“{$text}” should open {$expected}");
            }
        }
        foreach ($result['langs'] as $text => $code) {
            $this->assertSame($code, $result['out'][$text], "“{$text}” should switch to {$code}");
        }
        $this->assertNull($result['out']['how much is the space for 100 guests?'], 'a question goes to the AI, not to the menu');
    }
}
