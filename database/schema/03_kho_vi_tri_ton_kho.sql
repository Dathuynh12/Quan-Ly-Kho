-- FILE: database/schema/03_kho_vi_tri_ton_kho.sql
-- Tạo kệ, vị trí rồi tồn kho để các khóa ngoại đi theo thứ tự phụ thuộc.

-- Bảng ke_kho lưu từng kệ vật lý; cặp day_ke/so_ke xác định duy nhất một kệ.
CREATE TABLE ke_kho (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    day_ke CHAR(1) NOT NULL,
    so_ke TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ke_kho_day_so (day_ke, so_ke)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng vi_tri lưu tầng trên một kệ; ma_vi_tri dễ quét, uu_tien_lay_hang điều khiển gợi ý lấy.
CREATE TABLE vi_tri (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_vi_tri VARCHAR(20) NOT NULL,
    ke_kho_id BIGINT UNSIGNED NOT NULL,
    tang TINYINT UNSIGNED NOT NULL,
    uu_tien_lay_hang TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vi_tri_ma_vi_tri (ma_vi_tri),
    UNIQUE KEY uq_vi_tri_ke_tang (ke_kho_id, tang),
    CONSTRAINT fk_vi_tri_ke_kho_id
        FOREIGN KEY (ke_kho_id) REFERENCES ke_kho (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng ton_kho lưu số lượng theo từng cặp sản phẩm/vị trí; CHECK ngăn tồn âm.
CREATE TABLE ton_kho (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    san_pham_id BIGINT UNSIGNED NOT NULL,
    vi_tri_id BIGINT UNSIGNED NOT NULL,
    so_luong INT NOT NULL DEFAULT 0,
    cap_nhat_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ton_kho_san_pham_vi_tri (san_pham_id, vi_tri_id),
    CONSTRAINT chk_ton_kho_so_luong_khong_am CHECK (so_luong >= 0),
    CONSTRAINT fk_ton_kho_san_pham_id
        FOREIGN KEY (san_pham_id) REFERENCES san_pham (id),
    CONSTRAINT fk_ton_kho_vi_tri_id
        FOREIGN KEY (vi_tri_id) REFERENCES vi_tri (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
