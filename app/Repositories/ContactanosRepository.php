<?php

namespace App\Repositories;

use App\Models\Contactanos;
use App\DTOs\Contactanos\CreateContactanosDTO;
use App\DTOs\Contactanos\UpdateContactanosDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContactanosRepository
{
    public function getPaginated(int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        // La collation utf8mb4_unicode_ci ya ignora tildes y mayúsculas en LIKE
        return Contactanos::query()
            ->when($search !== null && $search !== '', function ($query) use ($search) {
                // Que % y _ se busquen como texto y no como comodines
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(fn ($q) => $q->where('nombre', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('id_contactanos', 'like', $like));
            })
            ->paginate($perPage);
    }

    public function findById(int $id): ?Contactanos
    {
        return Contactanos::find($id);
    }

    public function create(CreateContactanosDTO $dto): Contactanos
    {
        return Contactanos::create($dto->toArray());
    }

    public function update(Contactanos $contacto, UpdateContactanosDTO $dto): bool
    {
        return $contacto->update($dto->toArray());
    }

    public function delete(Contactanos $contacto): bool
    {
        return $contacto->delete();
    }
}
