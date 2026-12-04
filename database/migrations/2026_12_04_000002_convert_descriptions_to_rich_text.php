<?php

use App\Support\PortfolioContent;
use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Descriptions move from plain text / Markdown to rich-text HTML (App\Support\RichText).
 * Career descriptions were "one highlight per line" and become a bulleted list.
 */
return new class extends Migration
{
    /** table => field */
    private const FIELDS = [
        'projects' => 'description',
        'careers' => 'description',
        'services' => 'description',
        'certifications' => 'description',
        'specialists' => 'description',
        'profiles' => 'about',
    ];

    public function up(): void
    {
        Schema::table('certifications', fn (Blueprint $table) => $table->text('description')->nullable()->change());
        Schema::table('specialists', fn (Blueprint $table) => $table->text('description')->nullable()->change());

        $this->convert(function (string $table, ?string $value, array $row, ?string $locale) {
            if ($value === null || $this->isHtml($value)) {
                return $value;
            }
            if ($table === 'services') {
                // The card already shows the short description; drop it where the details repeated it.
                $short = (string) ($locale ? (json_decode($row['translations'] ?? '', true)[$locale]['short_description'] ?? '') : $row['short_description']);
                if ($short !== '' && str_starts_with(trim($value), $short)) {
                    $value = Str::after(trim($value), $short);
                }
            }

            return RichText::fromLegacy($value, lines: $table === 'careers') ?: null;
        });
    }

    public function down(): void
    {
        $this->convert(fn (string $table, ?string $value) => $value === null ? null : $this->toPlain($value, $table === 'careers'));

        DB::table('certifications')->whereRaw('LENGTH(description) > 500')->update(['description' => DB::raw('SUBSTR(description, 1, 500)')]);
        DB::table('specialists')->whereRaw('LENGTH(description) > 255')->update(['description' => DB::raw('SUBSTR(description, 1, 255)')]);
        Schema::table('certifications', fn (Blueprint $table) => $table->string('description', 500)->nullable()->change());
        Schema::table('specialists', fn (Blueprint $table) => $table->string('description', 255)->nullable()->change());
    }

    /** Applies $map(table, value, row, locale|null) to every base value and translated copy. */
    private function convert(callable $map): void
    {
        foreach (self::FIELDS as $table => $field) {
            DB::table($table)->orderBy('id')->each(function ($row) use ($table, $field, $map) {
                $row = (array) $row;
                $changes = [$field => $map($table, $row[$field], $row, null)];

                $translations = json_decode($row['translations'] ?? '', true);
                if (is_array($translations)) {
                    foreach ($translations as $locale => $values) {
                        if (isset($values[$field]) && is_string($values[$field])) {
                            $converted = $map($table, $values[$field], $row, $locale);
                            if ($converted === null || $converted === '') {
                                unset($translations[$locale][$field]);
                            } else {
                                $translations[$locale][$field] = $converted;
                            }
                        }
                    }
                    $translations = array_filter($translations);
                    $changes['translations'] = $translations ? json_encode($translations, JSON_UNESCAPED_UNICODE) : null;
                }

                DB::table($table)->where('id', $row['id'])->update($changes);
            });
        }

        PortfolioContent::flush();
    }

    private function isHtml(string $value): bool
    {
        return (bool) preg_match('#^\s*<(p|h[2-4]|ul|ol|blockquote|pre|table|hr)\b#i', $value);
    }

    private function toPlain(string $html, bool $lines): string
    {
        $text = preg_replace(['#<li[^>]*>#i', '#</(p|h[2-4]|li|blockquote|pre|tr)>|<br\s*/?>|<hr\s*/?>#i'], [$lines ? '- ' : '', "\n"], $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+\n/', "\n", $text)));
    }
};
