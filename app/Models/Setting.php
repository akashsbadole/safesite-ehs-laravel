<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $guarded = [];

    public static function get(string $key, mixed $default = null, bool $secret = false): mixed
    {
        $v = static::query()->find($key)?->value;
        if ($v === null || $v === '') {
            return $default;
        }
        if ($secret) {
            try {
                return Crypt::decryptString($v);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $v;
    }

    public static function put(string $key, ?string $value, bool $secret = false): void
    {
        if ($value === null || $value === '') {
            static::query()->where('key', $key)->delete();

            return;
        }
        static::query()->updateOrCreate(['key' => $key], ['value' => $secret ? Crypt::encryptString($value) : $value]);
    }
}
