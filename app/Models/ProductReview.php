<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class ProductReview extends Model
{
    // Add this relationship
	protected $fillable = [
        'product_id',
        'user_id',
        'rating_value',
        'rating_title',
        'rating_desc',
        'is_active',
        'is_guest',
        'guest_name',
        'guest_email',
    ];
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id'); // adjust if your column is named differently
    }
}
