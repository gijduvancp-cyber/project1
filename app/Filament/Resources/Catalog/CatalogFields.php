<?php

namespace App\Filament\Resources\Catalog;

use App\Domain\Catalog\CatalogWriter;
use App\Models\Color;
use App\Models\Size;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class CatalogFields
{
    public static function color(): Select
    {
        return self::lookup('color_id', Color::class);
    }

    public static function size(): Select
    {
        return self::lookup('size_id', Size::class);
    }

    private static function lookup(string $field, string $model): Select
    {
        return Select::make($field)
            ->options(fn () => $model::orderBy('name')->pluck('name', 'id'))
            ->searchable()
            ->required()
            ->exists($model, 'id')
            ->createOptionForm([
                TextInput::make('name')->required()->maxLength($model === Color::class ? 100 : 50)->unique($model, 'name'),
            ])
            ->createOptionUsing(function (array $data) use ($model): int {
                Gate::authorize('create', $model);

                return $model::create(['name' => $data['name']])->getKey();
            });
    }

    public static function money(string $name): TextInput
    {
        return TextInput::make($name)->inputMode('decimal')->regex('/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/');
    }

    public static function sortOrder(): TextInput
    {
        return TextInput::make('sort_order')->integer()->minValue(0)->maxValue(65535)->default(0)->required();
    }

    public static function save(Model $record, array $data, string $statePath): Model
    {
        try {
            return app(CatalogWriter::class)->save($record, $data);
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $field => $messages) {
                $errors[$statePath.'.'.$field] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }
}
