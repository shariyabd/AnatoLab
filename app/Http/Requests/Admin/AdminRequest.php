<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\I18n\Phrase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Validator;
use RuntimeException;

/**
 * Shared base for admin write requests.
 *
 * `authorize()` is deliberately NOT overridden to return `true`. Each subclass
 * names the policy ability it needs, so a request class cannot be reused on a
 * route whose authorization it never considered. The `admin` middleware still
 * guards the area; this guards the action (docs/architecture.md §14).
 *
 * `administrator()` is the invariant-1 seam: the services take a typed User,
 * and this is where the session becomes one, so no service ever reaches for
 * the authenticated-user helper itself.
 */
abstract class AdminRequest extends FormRequest
{
    /**
     * The authenticated administrator.
     *
     * Throws rather than returning null. Every route using one of these sits
     * behind `auth` and `admin`, so a missing user is a routing bug, and a
     * nullable return would push a meaningless null check into every caller.
     */
    public function administrator(): User
    {
        $user = $this->user();

        if (! $user instanceof User) {
            throw new RuntimeException('An admin request reached a controller without an authenticated administrator.');
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;

    /**
     * Field names for Laravel's validation messages, in the request's locale:
     * "The organ field is required." / "অঙ্গ ফিল্ডটি আবশ্যক।" rather than
     * "organ id". Rows of a repeating list are named by position — "option 3
     * text", "বিকল্প ৩-এর লেখা" — so a failed save says which row to fix.
     *
     * Subclasses that add names spread this in first.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach (array_keys($this->rules()) as $key) {
            if (preg_match('/^(.+)\.\*\.([A-Za-z_]+)$/', $key, $match) === 1) {
                $names += $this->rowNames($match[1], $match[2]);

                continue;
            }

            if (str_contains($key, '*')) {
                continue;
            }

            $leaf = str_contains($key, '.') ? substr($key, (int) strrpos($key, '.') + 1) : $key;

            if (Lang::has("admin.attributes.fields.{$leaf}")) {
                $names[$key] = (string) __("admin.attributes.fields.{$leaf}");
            }
        }

        return $names;
    }

    /**
     * Runs after every other rule and hook: Laravel fills `:max`, `:min`, … in
     * with ASCII digits, and a Bangla sentence reads them in Bangla digits
     * ("২৫৫ অক্ষরের বেশি"), as the rest of the interface does.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            static function (Validator $validator): void {
                $locale = App::getLocale();
                $errors = $validator->errors();

                if (Phrase::digits('0', $locale) === '0' || $errors->isEmpty()) {
                    return;
                }

                foreach ($errors->messages() as $key => $messages) {
                    $errors->forget($key);

                    foreach ($messages as $message) {
                        $errors->add($key, Phrase::digits($message, $locale));
                    }
                }
            },
        ];
    }

    /**
     * `options.0.label`, `options.1.label`, … for however many rows were sent.
     *
     * @return array<string, string>
     */
    private function rowNames(string $list, string $leaf): array
    {
        $rows = $this->input($list);
        $item = substr($list, (int) strrpos($list, '.') + (str_contains($list, '.') ? 1 : 0));

        if (! is_array($rows) || ! Lang::has("admin.attributes.rows.{$item}") || ! Lang::has("admin.attributes.row_fields.{$leaf}")) {
            return [];
        }

        $names = [];

        foreach (array_keys($rows) as $index) {
            if (! is_int($index)) {
                continue;
            }

            $names["{$list}.{$index}.{$leaf}"] = (string) __('admin.attributes.row', [
                'item' => __("admin.attributes.rows.{$item}"),
                'position' => Phrase::digits((string) ($index + 1), App::getLocale()),
                'field' => __("admin.attributes.row_fields.{$leaf}"),
            ]);
        }

        return $names;
    }
}
