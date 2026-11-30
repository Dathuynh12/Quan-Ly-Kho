# Quy ước chung của API

## Định dạng response

Response thành công luôn có đủ `success`, `data` và `message`:

```json
{
  "success": true,
  "data": {},
  "message": "..."
}
```

Response lỗi có `success: false` và object `error`. `fields` chỉ xuất hiện khi
lỗi gắn với một hay nhiều trường nhập:

```json
{
  "success": false,
  "error": {
    "code": "DU_LIEU_KHONG_HOP_LE",
    "message": "Dữ liệu gửi lên không hợp lệ.",
    "fields": {
      "mat_khau": ["Trường này là bắt buộc."]
    }
  }
}
```

Mọi response dùng `Content-Type: application/json; charset=utf-8`.

## Mã lỗi và HTTP status

| HTTP | Mã lỗi | Ý nghĩa |
|---:|---|---|
| 400 | `JSON_KHONG_HOP_LE` | Body không phải JSON object hợp lệ |
| 401 | `CHUA_DANG_NHAP` | Chưa đăng nhập hoặc session không còn hợp lệ |
| 401 | `SAI_THONG_TIN_DANG_NHAP` | Tên đăng nhập không tồn tại hoặc mật khẩu sai |
| 403 | `KHONG_CO_QUYEN` | Đã đăng nhập nhưng vai trò không được phép |
| 403 | `TAI_KHOAN_BI_KHOA` | Mật khẩu đúng nhưng tài khoản đang bị khóa |
| 405 | `PHUONG_THUC_KHONG_DUOC_HO_TRO` | Endpoint không hỗ trợ HTTP method được gửi |
| 422 | `DU_LIEU_KHONG_HOP_LE` | Thiếu hoặc sai dữ liệu; chi tiết nằm trong `error.fields` |
| 500 | `MA_LOI_HE_THONG` | Lỗi bất ngờ phía máy chủ; chi tiết chỉ ghi trong log server |

## Phân trang

Endpoint danh sách dùng query `page` và `per_page`. Mặc định `page=1`,
`per_page=20`; `per_page` tối đa là 100. Dữ liệu phân trang trả về theo dạng:

```json
{
  "items": [],
  "tong": 0,
  "trang": 1,
  "per_page": 20
}
```

## Session và tên trường

- Đăng nhập bằng cookie `wms_sid` (HttpOnly, SameSite=Lax).
- Frontend gọi API cùng origin bằng `fetch` với `credentials: 'same-origin'` để
  trình duyệt gửi cookie session.
- Tên trường JSON dùng cùng tên cột DB, ví dụ `ten_dang_nhap` và `vai_tro_id`.
- Endpoint được gọi với đường dẫn tương đối từ base URL trong
  `backend/config/config.php`.
