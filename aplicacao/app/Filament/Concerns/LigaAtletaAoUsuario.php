<?php

namespace App\Filament\Concerns;

use App\Models\Atleta;

trait LigaAtletaAoUsuario
{
    public ?int $atletaVinculo = null;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->separarAtleta($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->separarAtleta($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['atleta_id'] = $this->getRecord()->atleta?->id;

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->ligarAtleta();
    }

    protected function afterSave(): void
    {
        $this->ligarAtleta();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function separarAtleta(array $data): array
    {
        $this->atletaVinculo = filled($data['atleta_id'] ?? null) ? (int) $data['atleta_id'] : null;
        unset($data['atleta_id']);

        return $data;
    }

    private function ligarAtleta(): void
    {
        $usuario = $this->getRecord();
        Atleta::query()->where('usuario_id', $usuario->id)->update(['usuario_id' => null]);

        if ($this->atletaVinculo) {
            Atleta::query()->whereKey($this->atletaVinculo)->update(['usuario_id' => $usuario->id]);
        }
    }
}
