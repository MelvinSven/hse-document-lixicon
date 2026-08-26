<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Role> */
class RoleFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word());

        return [
            'name' => $name,
            'slug' => strtolower($name),
            'is_admin' => false,
            'has_full_access' => false,
        ];
    }

    /**
     * The migration seeds an Admin role so the pre-existing account is not
     * locked out, so this reuses that row rather than colliding on the slug.
     */
    public function admin(): static
    {
        return $this->state(fn () => [
            'name' => 'Admin',
            'slug' => 'admin',
            'is_admin' => true,
            'has_full_access' => true,
        ]);
    }

    /** Reaches and writes every document, administers nothing. */
    public function fullAccess(): static
    {
        return $this->state(fn () => ['is_admin' => false, 'has_full_access' => true]);
    }
}
