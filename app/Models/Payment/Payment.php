<?php

namespace App\Models\Payment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Payment extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    public const PROOF_DISK = 'local';

    protected $fillable = [
        'driver',
        'payable_type',
        'payable_id',
        'order_id',
        'transaction_id',
        'payment_type',
        'account_number',
        'account_code',
        'channel',
        'expired_at',
        'paid_at',
        'amount',
    ];

    protected $casts = [
        'expired_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    // Get the activity log options.
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['driver', 'payment_type', 'channel', 'amount', 'paid_at', 'expired_at'])
            ->logOnlyDirty();
    }

    public function payable()
    {
        return $this->morphTo();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')
            ->useDisk(self::PROOF_DISK)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Resolve an authorized URL for the manual payment proof image.
     * Supports both newly uploaded private-disk proofs and legacy public-disk proofs.
     */
    public function proofUrl(?string $orderReference = null, bool $forCms = false): string
    {
        $media = $this->getFirstMedia('image');

        if (! $media) {
            return '';
        }

        if ($forCms) {
            return route('cms.order.payment-proof', ['payment' => $this->id]);
        }

        if ($orderReference !== null && $orderReference !== '') {
            return URL::temporarySignedRoute(
                'transaction.proof',
                now()->addHours(24),
                ['order' => $orderReference],
            );
        }

        return '';
    }
}
