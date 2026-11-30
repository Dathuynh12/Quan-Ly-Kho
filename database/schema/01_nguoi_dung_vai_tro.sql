-- FILE: database/schema/01_nguoi_dung_vai_tro.sql
-- Tạo vai_tro trước nguoi_dung để khóa ngoại luôn trỏ tới vai trò đã có.

-- Bảng vai_tro lưu mã ADMIN/STAFF và tên vai trò; ma_vai_tro là duy nhất để tìm vai trò ổn định.
CREATE TABLE vai_tro (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_vai_tro VARCHAR(20) NOT NULL,
    ten_vai_tro VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vai_tro_ma_vai_tro (ma_vai_tro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng nguoi_dung lưu tài khoản; mat_khau_hash giữ mật khẩu đã băm, vai_tro_id quyết định quyền.
CREATE TABLE nguoi_dung (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_dang_nhap VARCHAR(50) NOT NULL,
    mat_khau_hash VARCHAR(255) NOT NULL,
    ho_ten VARCHAR(150) NOT NULL,
    vai_tro_id BIGINT UNSIGNED NOT NULL,
    trang_thai TINYINT NOT NULL DEFAULT 1,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cap_nhat_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nguoi_dung_ten_dang_nhap (ten_dang_nhap),
    CONSTRAINT fk_nguoi_dung_vai_tro_id
        FOREIGN KEY (vai_tro_id) REFERENCES vai_tro (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
