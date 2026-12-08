<?php

namespace Tonysm\RichTextLaravel\Tests;

use DOMDocument;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Orchestra;
use Tonysm\RichTextLaravel\RichTextLaravel;

class TestCase extends Orchestra
{
    use RefreshDatabase;
    use WithWorkbench;

    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName): string => 'Tonysm\\RichTextLaravel\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );

        RichTextLaravel::clearEncryptionHandlers();
    }

    public function getEnvironmentSetUp($app): void
    {
        config()->set('database.default', 'testing');
    }

    /**
     * Compares the HTML regardless of how the attributes were quoted, since that changes between libxml2 versions.
     */
    protected function assertSameHtml(string $expected, string $actual): void
    {
        $normalize = function (string $html): string {
            $document = new DOMDocument;
            $document->loadHTML("<div>{$html}</div>", LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED | LIBXML_NOERROR);

            return $document->saveHTML($document->documentElement);
        };

        $this->assertEquals($normalize($expected), $normalize($actual));
    }
}
