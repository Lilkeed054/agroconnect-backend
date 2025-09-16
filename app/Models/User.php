<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'country',
        'city',
        'phone',
        'store_name',
        'store_description',
        'verified',
        'verified_at',
        'profile_image',
        // ---- Payment / Payout fields ----
        'payout_method',
        'payout_account',
        'payout_name',
        'bank_name',
        'bank_branch',
        'paynow_email',
        'paypal_email',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Default attribute values.
     */
    protected $attributes = [
        'role' => 'customer',
        'verified' => false,
    ];

    // ============================================================
    // RELATIONSHIPS
    // ============================================================

    /**
     * Get the products owned by this user (vendor).
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'vendor_id');
    }

    /**
     * Get the cart items for this user.
     */
    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Get the orders placed by this user (customer).
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the messages sent by this user.
     */
    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * Get the messages received by this user.
     */
    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    // ============================================================
    // HELPER METHODS
    // ============================================================

    /**
     * Check if the user is a vendor.
     */
    public function isVendor(): bool
    {
        return $this->role === 'vendor';
    }

    /**
     * Check if the user is a customer.
     */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if the user is verified (only meaningful for vendors).
     */
    public function isVerified(): bool
    {
        return (bool) $this->verified;
    }
}