<?php

declare(strict_types=1);

namespace Nuewire\Media\Support;

use Illuminate\Database\Eloquent\Model;
use Throwable;

final class RevisionPresenter
{
    /** @return list<array<string,string>> */
    public function rows(Model $model, string $locale = 'id'): array
    {
        if (! method_exists($model, 'revisionHistory')) {
            return [];
        }

        return $model->revisionHistory()
            ->latest('id')
            ->limit(max(1, (int) config('nuewire.media.revision.history_limit', 100)))
            ->get()
            ->map(function ($revision) use ($locale): array {
                $actor = null;
                try {
                    $user = $revision->userResponsible();
                    if ($user) {
                        $actor = (string) ($user->name ?? $user->email ?? $user->getAuthIdentifier());
                    }
                } catch (Throwable) {
                    $actor = null;
                }

                return [
                    'field' => $this->label((string) $revision->key, $locale),
                    'old' => $this->value((string) $revision->key, $revision->old_value, $locale),
                    'new' => $this->value((string) $revision->key, $revision->new_value, $locale),
                    'actor' => $actor ?: ((string) ($revision->user_id ?? '') ?: '—'),
                    'time' => optional($revision->created_at)->format('d M Y H:i:s') ?? '—',
                ];
            })->all();
    }

    private function label(string $field, string $locale): string
    {
        $labels = [
            'nama' => ['id' => 'Nama', 'en' => 'Name'],
            'slug' => ['id' => 'Slug', 'en' => 'Slug'],
            'tanggal_kegiatan' => ['id' => 'Tanggal kegiatan', 'en' => 'Activity date'],
            'keterangan' => ['id' => 'Keterangan', 'en' => 'Description'],
            'is_aktif' => ['id' => 'Status aktif', 'en' => 'Active status'],
            'deleted_at' => ['id' => 'Archive', 'en' => 'Archive'],
        ];

        return $labels[$field][$locale] ?? $labels[$field]['id'] ?? $field;
    }

    private function value(string $field, mixed $value, string $locale): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if ($field === 'is_aktif') {
            return (bool) $value ? ($locale === 'en' ? 'Active' : 'Aktif') : ($locale === 'en' ? 'Inactive' : 'Tidak aktif');
        }
        return mb_strimwidth((string) $value, 0, 300, '…');
    }
}
