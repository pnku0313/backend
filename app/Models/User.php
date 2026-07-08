<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasApiTokens, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'status',
        'created_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // 🛒 Relationships
    public function cart()
    {
        return $this->hasOne(Cart::class)->where('status', 'active');
    }

    public function cartItems()
	{
		return $this->hasManyThrough(CartItem::class, Cart::class)
					->whereHas('cart', function ($q) {
						$q->where('status', 'active'); // adjust your active flag/column
					});
	}

	public function cartCount()
	{
		return $this->cartItems()->count();
	}

    public function wishlist()
    {
        return $this->hasMany(ProductWishlist::class);
    }
	public function orders(){
        return $this->hasMany(Order::class);
    }

    // ✉️ Shortcut to send GreetingMail
    public function sendGreetingMail()
    {
        $this->notify(new \App\Notifications\GreetingMail());
    }
	
}
