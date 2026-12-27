<?php

namespace App\Http\Livewire\Components;

use App\Domains\Auth\Models\User;
use App\Helpers\DescriptionHelper;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;

/**
 * Columns shared by the article, event and news tables.
 */
trait FormatsContentColumns
{
  protected function authorColumn(): Column
  {
    // Not 'author.name': the library would join users, making created_at ambiguous.
    return Column::make('Author', 'author_id')
      ->format(fn($value, $row) => $row->author?->name ?? '-')
      ->sortable(fn(Builder $query, string $direction) => $query->orderBy(
        User::select('name')->whereColumn('users.id', $query->getModel()->getTable() . '.author_id'),
        $direction
      ))
      ->searchable(fn(Builder $query, string $term) => $query->orWhereHas(
        'author',
        fn(Builder $query) => $query->where('name', 'like', "%{$term}%")
      ));
  }

  protected function excerpt(string $html): string
  {
    $text = DescriptionHelper::process($html);

    return mb_strlen($text) > 250 ? mb_substr($text, 0, 250) . '...' : $text;
  }
}
