# API quản lý tài khoản

Tất cả endpoint trong tài liệu này yêu cầu session ADMIN. Chưa đăng nhập nhận
HTTP 401; tài khoản STAFF nhận HTTP 403. Các JSON ví dụ dưới đây được ghi lại
từ response thật của API.

## Danh sách tài khoản

`GET /admin/users/list.php`

Query tùy chọn:

| Tham số | Ý nghĩa |
|---|---|
| `q` | Tìm gần đúng theo `ten_dang_nhap` hoặc `ho_ten` |
| `vai_tro` | Lọc `ADMIN` hoặc `STAFF` |
| `trang_thai` | Lọc `0` (khóa) hoặc `1` (hoạt động) |
| `page` | Trang, mặc định 1 |
| `per_page` | Số dòng, mặc định 20, tối đa 100 |

Mỗi item chỉ có `id`, `ten_dang_nhap`, `ho_ten`, `vai_tro`, `trang_thai` và
`tao_luc`. Ví dụ response thực tế:

```json
{"success":true,"data":{"items":[{"id":7,"ten_dang_nhap":"test_b03_docs_73b5f2","ho_ten":"TEST B03 documentation sample","vai_tro":"STAFF","trang_thai":1,"tao_luc":"2026-11-30 20:48:08"}],"tong":1,"trang":1,"per_page":20},"message":"Lấy danh sách tài khoản thành công."}
```

## Tạo tài khoản

`POST /admin/users/create.php`

```json
{
  "ten_dang_nhap": "nhan_vien.01",
  "mat_khau": "<mat_khau_tu_8_ky_tu>",
  "ho_ten": "Nguyen Van A",
  "vai_tro": "STAFF"
}
```

Tên đăng nhập được chuyển thành chữ thường và chỉ chấp nhận 3–30 ký tự `a-z`,
`0-9`, `_`, `.`. Mật khẩu cần ít nhất 8 ký tự. Response thành công dùng HTTP
201 và không chứa mật khẩu hoặc hash. Ví dụ thực tế:

```json
{"success":true,"data":{"id":7,"ten_dang_nhap":"test_b03_docs_73b5f2","ho_ten":"TEST B03 documentation sample","vai_tro":"STAFF","trang_thai":1,"tao_luc":"2026-11-30 20:48:08"},"message":"Tạo tài khoản thành công."}
```

Tên đã tồn tại trả HTTP 409 `TRUNG_TEN_DANG_NHAP`. Dữ liệu sai trả HTTP 422.
Ví dụ response thật khi thiếu `mat_khau`:

```json
{"success":false,"error":{"code":"DU_LIEU_KHONG_HOP_LE","message":"Dữ liệu gửi lên không hợp lệ.","fields":{"mat_khau":["Trường này là bắt buộc."]}}}
```

## Đặt lại mật khẩu

`POST /admin/users/reset_password.php`

```json
{
  "nguoi_dung_id": 12,
  "mat_khau_moi": "<mat_khau_moi_tu_8_ky_tu>"
}
```

Mật khẩu mới được băm trước khi lưu; mật khẩu cũ sẽ không đăng nhập được nữa.

## Đổi vai trò

`POST /admin/users/set_role.php`

```json
{
  "nguoi_dung_id": 12,
  "vai_tro": "ADMIN"
}
```

Giá trị `vai_tro` chỉ nhận `ADMIN` hoặc `STAFF`. Admin không thể tự hạ quyền
của mình. Hệ thống trả HTTP 409 `PHAI_CON_IT_NHAT_MOT_ADMIN` nếu thao tác sẽ
khiến không còn Admin đang hoạt động.

## Bật hoặc khóa tài khoản

`POST /admin/users/set_status.php`

```json
{
  "nguoi_dung_id": 12,
  "trang_thai": 0
}
```

`trang_thai` nhận `0` (khóa) hoặc `1` (hoạt động). Admin không thể tự khóa
mình; thao tác cũng không được làm mất Admin hoạt động cuối cùng. Khi tài khoản
bị khóa, session đang có sẽ bị từ chối ở request API kế tiếp.

Không có endpoint xóa tài khoản; dùng trạng thái khóa để giữ lịch sử.
