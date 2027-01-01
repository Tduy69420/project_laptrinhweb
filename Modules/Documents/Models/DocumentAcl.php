<?php

namespace Modules\Documents\Models;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class DocumentAcl extends Model
{
    protected $table = 'doc_acls';

    // Không cho phép gán hàng loạt dữ liệu trực tiếp từ người dùng.
    protected $guarded = ['*'];

    // Các loại tài nguyên.
    public const RESOURCE_FOLDER = 'folder';
    public const RESOURCE_DOCUMENT = 'document';

    // Các loại chủ thể được cấp quyền.
    public const SUBJECT_USER = 'user';
    public const SUBJECT_ROLE = 'role';

    // Danh sách hành động được hỗ trợ.
    public const ACTIONS = [
        'view',
        'download',
        'update',
        'delete',
        'share',
        'create',
        'move',
        'archive',
        'restore',
        'revoke',
    ];

    protected function casts(): array
    {
        return [
            'resource_id' => 'integer',
            'subject_id' => 'integer',
            'granted_by' => 'integer',
            'revoked_by' => 'integer',
            'inherit_to_children' => 'boolean',
            'granted_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    // Kiểm tra dữ liệu trước khi lưu.
    protected static function booted(): void
    {
        static::saving(function (self $acl): void {
            if (
                !in_array(
                    $acl->resource_type,
                    [self::RESOURCE_FOLDER, self::RESOURCE_DOCUMENT],
                    true
                )
                || !in_array(
                    $acl->subject_type,
                    [self::SUBJECT_USER, self::SUBJECT_ROLE],
                    true
                )
                || !in_array($acl->action, self::ACTIONS, true)
                || $acl->resource_id < 1
                || $acl->subject_id < 1
                || $acl->granted_by < 1
                || $acl->granted_at === null
            ) {
                throw new InvalidArgumentException(
                    'Thông tin ACL không hợp lệ.'
                );
            }

            // Chỉ thư mục mới được cấu hình kế thừa quyền.
            if (
                $acl->inherit_to_children
                && $acl->resource_type !== self::RESOURCE_FOLDER
            ) {
                throw new InvalidArgumentException(
                    'Chỉ ACL thư mục mới hỗ trợ kế thừa.'
                );
            }

            // Kiểm tra thời hạn cấp quyền.
            if (
                $acl->expires_at !== null
                && $acl->expires_at <= $acl->granted_at
            ) {
                throw new InvalidArgumentException(
                    'Thời hạn phải sau thời điểm cấp quyền.'
                );
            }

            // Kiểm tra thông tin thu hồi quyền.
            if (
                ($acl->revoked_at === null)
                !== ($acl->revoked_by === null)
                || (
                    $acl->revoked_at !== null
                    && (
                        $acl->revoked_by < 1
                        || $acl->revoked_at < $acl->granted_at
                        || trim((string) $acl->revocation_reason) === ''
                    )
                )
            ) {
                throw new InvalidArgumentException(
                    'Thông tin thu hồi quyền không hợp lệ.'
                );
            }
        });
    }

    // Quan hệ với người cấp quyền.
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    // Quan hệ với người thu hồi quyền.
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    // Tìm quyền theo tài nguyên.
    public function scopeForResource(
        Builder $query,
        string $type,
        int $id
    ): Builder {
        return $query
            ->where('resource_type', $type)
            ->where('resource_id', $id);
    }

    // Tìm quyền theo người dùng hoặc vai trò.
    public function scopeForSubject(
        Builder $query,
        string $type,
        int $id
    ): Builder {
        return $query
            ->where('subject_type', $type)
            ->where('subject_id', $id);
    }

    // Lọc các quyền còn hiệu lực.
    public function scopeActiveAt(
        Builder $query,
        ?DateTimeInterface $at = null
    ): Builder {
        $at ??= now();

        return $query
            ->where('granted_at', '<=', $at)
            ->whereNull('revoked_at')
            ->where(function (Builder $query) use ($at): void {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $at);
            });
    }

    // Kiểm tra hiệu lực thời gian của một quyền.
    // Không thay thế việc kiểm tra phân quyền tại Service/Policy.
    public function isActiveAt(
        ?DateTimeInterface $at = null
    ): bool {
        $at ??= now();

        return $this->granted_at !== null
            && $this->granted_at <= $at
            && $this->revoked_at === null
            && (
                $this->expires_at === null
                || $this->expires_at > $at
            );
    }
}