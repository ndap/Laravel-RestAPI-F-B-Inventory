<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Position;
use App\Models\Area;
use App\Models\StoreLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
        $position = Position::create([
            'position_id' => 'PST-001',
            'position_name' => 'Admin',
            'isActive' => true
        ]);

        $area = Area::create([
            'area_name' => 'Jakarta'
        ]);

        $storeLocation = StoreLocation::create([
            'area_id' => $area->area_id,
            'store_name' => 'Haus Jakarta 1',
            'store_address' => 'Jl. Sudirman No. 1, Jakarta'
        ]);

        // Create regular user
        $this->user = User::create([
            'employee_id' => 'EMP001',
            'full_name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password' => Hash::make('password123'),
            'phone' => '081234567890',
            'position_id' => 'PST-002',
            'store_location_id' => $storeLocation->store_location_id,
            'area_id' => $area->area_id,
            'isActive' => true
        ]);
    }

    public function test_get_user_profile_detail()
    {
        $response = $this->actingAs($this->user)
            ->getJson("/api/users/{$this->user->employee_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User profile retrieved successfully'
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'full_name',
                    'employee_id',
                    'email',
                    'phone',
                    'photo_profile',
                    'position',
                    'store_location',
                    'area_id',
                    'isActive'
                ]
            ]);
    }

    public function test_get_nonexistent_user_profile()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/users/NONEXISTENT');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'User not found'
            ]);
    }

    public function test_update_own_profile()
    {
        $updateData = [
            'full_name' => 'John Updated',
            'phone' => '081234567899',
            'email' => 'john.updated@example.com'
        ];

        $response = $this->actingAs($this->user)
            ->putJson('/api/profile/update', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Profile updated successfully'
            ]);

        $this->user->refresh();
        $this->assertEquals('John Updated', $this->user->full_name);
        $this->assertEquals('081234567899', $this->user->phone);
        $this->assertEquals('john.updated@example.com', $this->user->email);
    }

    public function test_update_profile_with_invalid_email()
    {
        // Create another user with different email
        $otherUser = User::create([
            'employee_id' => 'EMP003',
            'full_name' => 'Other User',
            'email' => 'other@example.com',
            'password' => Hash::make('password123'),
            'isActive' => true
        ]);

        $updateData = [
            'email' => 'other@example.com' // Email already exists
        ];

        $response = $this->actingAs($this->user)
            ->putJson('/api/profile/update', $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_change_own_password()
    {
        $passwordData = [
            'current_password' => 'password123',
            'new_password' => 'newpassword123',
            'confirm_password' => 'newpassword123'
        ];

        $response = $this->actingAs($this->user)
            ->putJson('/api/profile/change-password', $passwordData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Password changed successfully'
            ]);

        // Verify password was actually changed
        $this->user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $this->user->password));
    }

    public function test_change_password_with_incorrect_current_password()
    {
        $passwordData = [
            'current_password' => 'wrongpassword',
            'new_password' => 'newpassword123',
            'confirm_password' => 'newpassword123'
        ];

        $response = $this->actingAs($this->user)
            ->putJson('/api/profile/change-password', $passwordData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);
    }

    public function test_change_password_with_mismatched_confirmation()
    {
        $passwordData = [
            'current_password' => 'password123',
            'new_password' => 'newpassword123',
            'confirm_password' => 'differentpassword'
        ];

        $response = $this->actingAs($this->user)
            ->putJson('/api/profile/change-password', $passwordData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['confirm_password']);
    }

    public function test_change_password_with_same_password()
    {
        $passwordData = [
            'current_password' => 'password123',
            'new_password' => 'password123',
            'confirm_password' => 'password123'
        ];

        $response = $this->actingAs($this->user)
            ->putJson('/api/profile/change-password', $passwordData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['new_password']);
    }

    public function test_update_profile_with_position_and_location()
    {
        $position = Position::create([
            'position_id' => 'PST-003',
            'position_name' => 'Manager',
            'isActive' => true
        ]);

        $area = Area::create([
            'area_name' => 'Bandung'
        ]);

        $storeLocation = StoreLocation::create([
            'area_id' => $area->area_id,
            'store_name' => 'Haus Bandung 1',
            'store_address' => 'Jl. Asia Afrika No. 10, Bandung'
        ]);

        $updateData = [
            'position_id' => $position->position_id,
            'store_location_id' => $storeLocation->store_location_id,
            'area_id' => $area->area_id
        ];

        $response = $this->actingAs($this->user)
            ->putJson('/api/profile/update', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Profile updated successfully'
            ]);

        $this->user->refresh();
        $this->assertEquals($position->position_id, $this->user->position_id);
        $this->assertEquals($storeLocation->store_location_id, $this->user->store_location_id);
        $this->assertEquals($area->area_id, $this->user->area_id);
    }

    public function test_update_profile_with_invalid_position()
    {
        $updateData = [
            'position_id' => 'INVALID-POSITION'
        ];

        $response = $this->actingAs($this->user)
            ->putJson('/api/profile/update', $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['position_id']);
    }

    public function test_get_current_user_profile()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/user');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User data retrieved successfully'
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'full_name',
                    'employee_id',
                    'email',
                    'phone',
                    'photo_profile',
                    'position',
                    'store_location',
                    'area_id',
                    'isActive'
                ]
            ]);
    }
}
