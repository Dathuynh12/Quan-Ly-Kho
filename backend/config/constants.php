<?php

// FILE: backend/config/constants.php
// LÀM GÌ: Gom các vai trò, trạng thái và mã lỗi dùng chung trong backend.
// NHẬN VÀO: Không nhận tham số; các giá trị là quy ước của WMS.
// TRẢ RA: Class hằng AppConstants để các lớp backend dùng thống nhất.
// CÓ THỂ BÁO LỖI GÌ: Không phát sinh lỗi khi nạp hằng số.

final class AppConstants
{
    public const ROLE_ADMIN = 'ADMIN';
    public const ROLE_STAFF = 'STAFF';

    public const TASK_PENDING = 'PENDING';
    public const TASK_ACTIVE = 'ACTIVE';
    public const TASK_COMPLETED = 'COMPLETED';

    public const TASK_TYPE_INBOUND = 'NHAP';
    public const TASK_TYPE_OUTBOUND = 'XUAT';

    public const TRANSACTION_INBOUND = 'NHAP';
    public const TRANSACTION_OUTBOUND = 'XUAT';
    public const TRANSACTION_TRANSFER = 'CHUYEN_KE';
    public const TRANSACTION_ADJUSTMENT = 'DIEU_CHINH';

    public const ERROR_SYSTEM = 'MA_LOI_HE_THONG';
    public const ERROR_INVALID_JSON = 'JSON_KHONG_HOP_LE';
    public const ERROR_INVALID_DATA = 'DU_LIEU_KHONG_HOP_LE';
    public const ERROR_UNSUPPORTED_METHOD = 'PHUONG_THUC_KHONG_DUOC_HO_TRO';
    public const ERROR_NOT_AUTHENTICATED = 'CHUA_DANG_NHAP';
    public const ERROR_FORBIDDEN = 'KHONG_CO_QUYEN';
    public const ERROR_INVALID_CREDENTIALS = 'SAI_THONG_TIN_DANG_NHAP';
    public const ERROR_ACCOUNT_DISABLED = 'TAI_KHOAN_BI_KHOA';
    public const ERROR_DUPLICATE_USERNAME = 'TRUNG_TEN_DANG_NHAP';
    public const ERROR_SELF_MANAGEMENT = 'KHONG_DUOC_TU_THAO_TAC';
    public const ERROR_LAST_ACTIVE_ADMIN = 'PHAI_CON_IT_NHAT_MOT_ADMIN';
    public const ERROR_USER_NOT_FOUND = 'KHONG_TIM_THAY_NGUOI_DUNG';
}
