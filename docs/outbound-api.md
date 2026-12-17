# PRADATA-MQ Outbound API

Use the Outbound API to read quarterly BPPSDM KP data and its KUSUKA enrichment fields. The API serves three quarterly datasets. Monthly data is available through the web app.

## Before your first request

Ask the PRADATA-MQ administrator for the deployment's HTTPS base URL and an active **Klien API** username and password. The examples use `https://pradata.example.org` as a placeholder. Send `Accept: application/json` on every request and keep credentials and tokens out of source code and logs. Response rows can contain personal data such as NIK, names, and phone numbers.

| Method and path | Purpose |
|---|---|
| `POST /api/auth/login` | Exchange API client credentials for a bearer token. |
| `GET /api/v1/triwulan/available` | List successful quarterly imports for a year. |
| `GET /api/v1/triwulan/data` | Read one page from the latest successful import for a dataset, year, and quarter. |

## 1. Get a bearer token

Send `username` and `password` as required JSON strings. Replace the example values with your deployment URL and client credentials.

```bash
BASE_URL='https://pradata.example.org'

curl -sS "${BASE_URL}/api/auth/login" \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  --data '{"username":"YOUR_API_USERNAME","password":"YOUR_API_PASSWORD"}'
```

Example HTTP `200` response with a placeholder token.

```json
{
  "status": 200,
  "message": "Berhasil",
  "data": {
    "token": "YOUR_BEARER_TOKEN",
    "expired": 1796086800
  }
}
```

Use `data.token` in the `Authorization: Bearer <token>` header. `data.expired` is a Unix timestamp in seconds. The default token lifetime is one hour and can vary by deployment. Call the same login endpoint before expiration to get a new token, then use it for subsequent requests.

```bash
TOKEN='YOUR_BEARER_TOKEN'
```

## 2. Find available imports

`GET /api/v1/triwulan/available` takes one required query parameter, `tahun`, an integer from `2000` through `2100`.

```bash
curl -sS "${BASE_URL}/api/v1/triwulan/available?tahun=2026" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer ${TOKEN}"
```

The response lists all successful imports for the requested year across organizational units (satker). This endpoint returns the list in one response. If the year has no successful imports, it returns HTTP `200` with `data: []`.

Example HTTP `200` response with illustrative values.

```json
{
  "status": 200,
  "message": "Berhasil",
  "data": [
    {
      "nama_data": "MASYARAKAT_DILATIH",
      "satker": "PUSLAT",
      "tahun": 2026,
      "triwulan": 2,
      "total_rows": 3,
      "enriched_rows": 1,
      "last_updated_at": "2026-12-01 09:00:00"
    }
  ]
}
```

| Field | Meaning |
|---|---|
| `nama_data` | Dataset code. |
| `satker` | Organizational unit code for the import. |
| `tahun`, `triwulan` | Reporting year and quarter, both integers. |
| `total_rows` | Number of rows recorded for the import. |
| `enriched_rows` | Number of imported rows whose NIK currently has a KUSUKA cache entry with status `FOUND`. |
| `last_updated_at` | Import record's update time, or `null`. The format is `YYYY-MM-DD HH:mm:ss` in the deployment's application timezone, which defaults to `Asia/Jakarta`. KUSUKA cache updates can change the returned enrichment fields independently of this timestamp. |

## 3. Pull dataset rows

`GET /api/v1/triwulan/data` accepts these query parameters.

| Parameter | Required | Values |
|---|---|---|
| `nama_data` | Yes | `KELOMPOK_DISULUH`, `MASYARAKAT_DILATIH`, or `PESERTA_DIDIK`. Use the exact uppercase code. |
| `tahun` | Yes | Integer from `2000` through `2100`. |
| `triwulan` | Yes | Integer from `1` through `4`. |
| `page` | No | Integer starting at `1`. Defaults to `1`. |
| `limit` | No | Page size from `1` through `1000`. Defaults to `100`. |

The endpoint selects one successful import, the one with the highest submission ID for the requested dataset, year, and quarter. If the availability list has several entries for that combination, one data request still returns rows from a single import. There is no `satker` filter, and the data response does not identify the selected satker.

```bash
curl -sS -G "${BASE_URL}/api/v1/triwulan/data" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer ${TOKEN}" \
  --data-urlencode 'nama_data=MASYARAKAT_DILATIH' \
  --data-urlencode 'tahun=2026' \
  --data-urlencode 'triwulan=2' \
  --data-urlencode 'page=1' \
  --data-urlencode 'limit=1'
```

Example HTTP `200` response with placeholder row values.

```json
{
  "status": 200,
  "message": "Berhasil",
  "meta": {
    "nama_data": "MASYARAKAT_DILATIH",
    "tahun": 2026,
    "triwulan": 2,
    "page": 1,
    "limit": 1,
    "total_data": 3,
    "total_pages": 3
  },
  "data": [
    {
      "no": "1",
      "penyelenggara": null,
      "nama": "EXAMPLE_NAME",
      "nik": "0000000000000000",
      "tempat_lahir": null,
      "tanggal_lahir": null,
      "jenis_kelamin": null,
      "pendidikan_terakhir": null,
      "telepon": null,
      "alamat": null,
      "provinsi": null,
      "kab_kota": null,
      "bidang_pelatihan": null,
      "jenis_pelatihan": null,
      "dukungan_program": null,
      "nama_pelatihan": null,
      "tanggal_pelatihan": null,
      "no_sertifikat": null,
      "link_sertifikat": null,
      "no_kusuka": null,
      "metode_pelatihan": null,
      "kusuka_status_pencarian": "FOUND",
      "kusuka_no_kusuka": "EXAMPLE_KUSUKA_NUMBER",
      "kusuka_nama_pelaku_kp": null,
      "kusuka_jenis_pelaku_kp": null,
      "kusuka_profesi_utama_text": null,
      "kusuka_prov_text": null,
      "kusuka_kab_text": null,
      "kusuka_bentuk_bu_text": null,
      "kusuka_status_text": null,
      "kusuka_desil_nasional": null
    }
  ]
}
```

### Pagination

1. Fetch page `1` with your chosen `limit`. `meta.total_data` counts all rows in the selected import and `meta.total_pages` gives the number of pages at that limit.
2. Increment `page` through `meta.total_pages`. Keep the dataset, year, quarter, and limit the same. Rows are ordered by their internal row ID, which the response omits.
3. If there is no matching import or the selected import is empty, HTTP `200` contains `data: []` with both totals set to `0`. A page beyond the end of a nonempty import also returns `data: []`, with the totals for that import.

Each request selects the latest successful import and reads the current KUSUKA cache. If an import is replaced during a pull, pages can come from different imports. For a recurring sync, fetch the full dataset and replace your stored copy after all pages succeed. Restart from page `1` if you know an import was replaced during the pull.

### Row fields by dataset

Each row is a flat JSON object. Imported values are strings when present, including numbers, NIK, and dates. Optional fields can be `null`. Keep identifiers as strings to preserve leading zeroes and precision.

**`KELOMPOK_DISULUH`**

```text
no, no_balai, satminkal, provinsi, kab_kota, nama_kelompok, ketua_kelompok,
nik_ketua_kelompok, kelamin_ketua_kelompok, kelas_kelompok, no_reg_kelompok,
bidang_usaha, jumlah_l, jumlah_p, jumlah_total, alamat_jalan, alamat_desa,
alamat_kecamatan, nama_penyuluh, no_telp_penyuluh, jenjang_penyuluh, link_profil,
link_pengesahan, link_piagam
```

**`MASYARAKAT_DILATIH`**

```text
no, penyelenggara, nama, nik, tempat_lahir, tanggal_lahir, jenis_kelamin,
pendidikan_terakhir, telepon, alamat, provinsi, kab_kota, bidang_pelatihan,
jenis_pelatihan, dukungan_program, nama_pelatihan, tanggal_pelatihan, no_sertifikat,
link_sertifikat, no_kusuka, metode_pelatihan
```

**`PESERTA_DIDIK`**

```text
nama, angkatan, tingkat, status, lokasi, tanggal_sk_do_tanggal_sk_skorsing,
tanggal_sk_aktif_kembali_tanggal_masuk_setelah_skorsing, nit_nis, tempat_lahir,
tanggal_lahir, jenis_kelamin, agama, address, desa_kel, kecamatan, provinsi,
kota_kab, kode_pos, phone1, satuan_pendidikan, kampus_induk, prodi, prodi_sh,
prodi_comb, tahun_lulus, level, jenjang, asal_sekolah, asal_usul, nama_ayah,
nama_ibu, alamat_ortu, desa_kel_2, kecamatan3, kabupaten_kota, kode_pos5, telp,
pekerjaan_ayah, pekerjaan_ibu, nik_kepala_keluarga, nomor_kusuka, nama_pemilik_kusuka,
hubungan_pemilik_kusuka_dengan_peserta_didik, nama_wali_apabila_kk_tidak_bersama_orangtua,
pekerjaan_wali, nik_peserta_didik, nisn
```

### KUSUKA fields on every row

PRADATA-MQ matches the KUSUKA cache using `nik_ketua_kelompok` for `KELOMPOK_DISULUH`, `nik` for `MASYARAKAT_DILATIH`, and `nik_kepala_keluarga` for `PESERTA_DIDIK`.

| Field | Value |
|---|---|
| `kusuka_status_pencarian` | `FOUND`, `NOT_FOUND`, `PENDING`, `ERROR`, or `null` when no cache entry exists. |
| `kusuka_no_kusuka` | KUSUKA number, as a string or `null`. |
| `kusuka_nama_pelaku_kp` | Registered name, as a string or `null`. |
| `kusuka_jenis_pelaku_kp` | Actor type, as a string or `null`. |
| `kusuka_profesi_utama_text` | Primary occupation, as a string or `null`. |
| `kusuka_prov_text` | Province, as a string or `null`. |
| `kusuka_kab_text` | Regency or city, as a string or `null`. |
| `kusuka_bentuk_bu_text` | Business entity type, as a string or `null`. |
| `kusuka_status_text` | KUSUKA record status, as a string or `null`. |
| `kusuka_desil_nasional` | National decile, as a string or `null`. |

## Error responses

Branch on the HTTP status code. Validation messages can vary with the deployment language.

| HTTP status | Cause and client action |
|---|---|
| `401 Unauthorized` | Login rejects incorrect credentials and inactive clients. On a data request, check the bearer header and renew the token if needed. A disabled or deleted client also receives `401`. |
| `422 Unprocessable Content` | A required parameter is missing or a supplied value fails validation. Read `errors` for the affected fields and correct the request. |

Example `401` from a protected endpoint.

```json
{
  "status": 401,
  "message": "Token Bearer tidak valid atau telah kedaluwarsa.",
  "data": null
}
```

Example `422` when `tahun` is missing and the deployment uses English validation messages.

```json
{
  "message": "The tahun field is required.",
  "errors": {
    "tahun": ["The tahun field is required."]
  }
}
```
