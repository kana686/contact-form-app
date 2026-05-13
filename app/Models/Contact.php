<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'first_name',
        'last_name',
        'gender',
        'email',
        'tel',
        'address',
        'building',
        'detail',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    public function scopeSearch($query, $request)
    {
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('first_name', 'like', "%{$keyword}%")
                    ->orWhere('last_name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('gender') && $request->gender !== '0') {
            $query->where('gender', $request->gender);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        return $query;
    }

    public function toCsvRow(): array
    {
        return [
            $this->id,
            "{$this->last_name} {$this->first_name}",
            $this->gender_label,
            $this->email,
            $this->tel,
            $this->address,
            $this->building,
            $this->category->content ?? '',
            $this->detail,
            $this->created_at->format('Y-m-d H:i'),
        ];
    }

    public function getGenderLabelAttribute(): string
    {
        return match ((int) $this->gender) {
            1 => '男性',
            2 => '女性',
            3 => 'その他',
            default => '',
        };
    }
}
