<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_acls', function (Blueprint $table): void {
            $table->id();

            // Tài nguyên là thư mục hoặc tài liệu.
            $table->string('resource_type', 20);
            $table->unsignedBigInteger('resource_id');

            // Chủ thể được cấp quyền là người dùng hoặc vai trò.
            $table->string('subject_type', 20);
            $table->unsignedBigInteger('subject_id');
            $table->string('action', 24);

            // Quyền kế thừa xuống thư mục con.
            $table->boolean('inherit_to_children')->default(false);

            // Thông tin cấp quyền.
            $table->foreignId('granted_by')
                ->constrained('users', 'id', 'doc_acls_granted_by_fk')
                ->onDelete('no action');

            $table->timestamp('granted_at');
            $table->timestamp('expires_at')->nullable();

            // Thông tin thu hồi quyền.
            $table->foreignId('revoked_by')->nullable()
                ->constrained('users', 'id', 'doc_acls_revoked_by_fk')
                ->onDelete('no action');

            $table->timestamp('revoked_at')->nullable();
            $table->string('revocation_reason', 255)->nullable();

            $table->timestamps();

            // Ngăn chặn quyền bị tạo trùng.
            $table->unique(
                [
                    'resource_type',
                    'resource_id',
                    'subject_type',
                    'subject_id',
                    'action'
                ],
                'doc_acls_resource_subject_action_unique'
            );

            // Hỗ trợ truy vấn phân quyền.
            $table->index(
                ['subject_type', 'subject_id', 'action'],
                'doc_acls_subject_action_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_acls');
    }
};