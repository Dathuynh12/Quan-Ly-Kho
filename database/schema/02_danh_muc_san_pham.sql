-- FILE: database/schema/02_danh_muc_san_pham.sql
-- Tạo danh_muc trước san_pham để mỗi sản phẩm thuộc một nhóm hợp lệ.

-- Bảng danh_muc gom sản phẩm theo nhóm; tên duy nhất tránh tạo hai danh mục trùng nhau.
CREATE TABLE danh_muc (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_danh_muc VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_danh_muc_ten_danh_muc (ten_danh_muc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng san_pham lưu mã định danh duy nhất và thuộc tính size/mau_sac có thể để trống.
CREATE TABLE san_pham (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_san_pham VARCHAR(30) NOT NULL,
    ten_san_pham VARCHAR(150) NOT NULL,
    danh_muc_id BIGINT UNSIGNED NOT NULL,
    size VARCHAR(20) NULL,
    mau_sac VARCHAR(100) NULL,
    trang_thai TINYINT NOT NULL DEFAULT 1,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_san_pham_ma_san_pham (ma_san_pham),
    KEY idx_san_pham_danh_muc_trang_thai (danh_muc_id, trang_thai),
    CONSTRAINT fk_san_pham_danh_muc_id
        FOREIGN KEY (danh_muc_id) REFERENCES danh_muc (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
