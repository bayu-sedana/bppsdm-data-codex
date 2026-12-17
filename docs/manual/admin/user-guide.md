# PRADATA-MQ Admin user guide

Use this guide to manage access, maintain reporting templates and reference data, and review monthly and quarterly reports. The steps use the Indonesian labels you see in PRADATA-MQ. A **Satker** is a reporting unit, such as PUSLUH or PUSLAT. The screenshots show a local installation and sample records.

- [Sign in and use the dashboard](#sign-in-and-use-the-dashboard)
- [Manage user accounts](#manage-user-accounts)
- [Manage API clients](#manage-api-clients)
- [Update the regional reference list](#update-the-regional-reference-list)
- [Activate reporting templates](#activate-reporting-templates)
- [Extend the monthly upload window](#extend-the-monthly-upload-window)
- [Download, submit, and correct monthly workbooks](#download-submit-and-correct-monthly-workbooks)
- [View and export monthly data](#view-and-export-monthly-data)
- [View and export quarterly data](#view-and-export-quarterly-data)
- [Monitor and retry KUSUKA enrichment](#monitor-and-retry-kusuka-enrichment)
- [Check Admin access and sign out](#check-admin-access-and-sign-out)

## Sign in and use the dashboard

1. Open the PRADATA-MQ address provided by your organization. For the local installation shown here, open [http://127.0.0.1:8002](http://127.0.0.1:8002).
2. Enter the email for your Admin account in **Alamat email** and your password in **Kata sandi**.
3. On a private device, select **Ingat saya di perangkat ini** if you want the browser to remember your session.
4. Click **Masuk ke PRADATA-MQ**. If the sign-in form reports invalid credentials or account status, check the email and password and confirm that the account is active.

![PRADATA-MQ sign-in form](../images/admin/01-login.png)

5. On **Dashboard**, select a Satker tab to see up to ten recent monthly and ten recent quarterly uploads for that unit. Use **Status impor**, progress, and **Keterangan** to see whether the imports are waiting, processing, successful, or failed.
6. The quarterly history also shows KUSUKA enrichment and certificate-link check statuses. Use **Manajemen Data Bulanan** or **Manajemen Data Triwulan** to open the matching report page with that Satker selected. Use the sidebar links when you want to start with a fresh selection.

![Admin dashboard with the first Satker selected](../images/admin/02-dashboard.png)

![Dashboard after switching to the PUSLAT tab](../images/admin/03-dashboard-satker.png)

## Manage user accounts

### Find an account

1. In the sidebar, click **Pengguna**.
2. Enter all or part of the name or email in **Cari nama atau email...** and click **Cari**. Clear the field and click **Cari** again to return to the full list.
3. Check the account’s **Role**, **Satker**, and **Status**. Use the page controls under the table if the results span several pages.

![User list showing role, Satker, status, and actions](../images/admin/04-users.png)

### Create an account

1. Click **Tambah pengguna**. Enter **Nama lengkap** and a unique **Email**.
2. In **Role**, choose **Admin** for system administration, **Pusat** for an operator who works with one Satker, or **Viewer** for read-only access to monthly data.
3. For **Pusat**, choose the operator’s **Satker**. The field is hidden for Admin and Viewer.
4. Enter a password of at least eight characters in **Kata sandi** and repeat it in **Konfirmasi kata sandi**. Leave **Akun aktif** selected to allow sign-in.
5. Click **Simpan pengguna**. The account list shows **Akun pengguna berhasil dibuat.** Use **Batal** to leave the form without saving.

![New Pusat user form with a Satker selected](../images/admin/05-user-create.png)

![Success message after creating a user](../images/admin/06-user-created.png)

### Edit, deactivate, or delete an account

1. Search for the account and confirm the email in the matching row. Click **Ubah**.
2. Update the account details as needed. To keep the current password, leave both password fields blank. To change it, enter and confirm the new password.
3. Clear **Akun aktif** to prevent sign-in while keeping the account record. Click **Simpan pengguna** and verify the new status in the list. The application prevents you from deactivating your own account.

![User search narrowed to the example account](../images/admin/07-user-search.png)

![Edit user form with Akun aktif cleared](../images/admin/08-user-edit.png)

4. To remove another account, click **Hapus** in its row. At **Hapus akun ini?**, choose **Cancel** to keep the account or **OK** to delete it. Check for **Akun pengguna berhasil dihapus.** Your own account has no **Hapus** button.

![Browser prompt asking whether to delete the user](../images/admin/09-user-delete-confirmation.png)

![Success message after deleting the example user](../images/admin/10-user-deleted.png)

## Manage API clients

A client is the account an external system uses to access the outbound API. Open **Klien API** to see each client’s username, last sign-in time, and status.

![API client list](../images/admin/11-api-clients.png)

### Create a client

1. Click **Tambah klien API**. Enter **Nama klien** and a unique **Username** for the integration.
2. Enter a password of at least 12 characters and repeat it in **Konfirmasi kata sandi**. Leave **Klien aktif** selected if the integration can start using the client.
3. Click **Simpan klien**. Look for **Klien API berhasil dibuat.** Use **Batal** to leave without saving.

![New API client form](../images/admin/12-api-client-create.png)

![Success message and new client in the list](../images/admin/13-api-client-created.png)

### Find, edit, deactivate, or delete a client

1. Use **Cari klien atau username...** and **Cari** to locate the client. Clear the search and click **Cari** again to show all clients.
2. Click **Ubah** in the client’s row. Update the name, username, or active status. Leave both password fields blank to keep the current password, or fill in both to set a new one.
3. Click **Simpan klien** and check for **Klien API berhasil diperbarui.** A deactivated client shows **Nonaktif** in the list.

![API client search results](../images/admin/14-api-client-search.png)

![Edit API client form with the active checkbox cleared](../images/admin/15-api-client-edit.png)

4. To remove the client, click **Hapus** on its row. At **Hapus klien API ini?**, choose **Cancel** to keep the client or **OK** to delete it. Check for **Klien API berhasil dihapus.**

![Browser prompt asking whether to delete the API client](../images/admin/16-api-client-delete-confirmation.png)

![Success message after deleting the example API client](../images/admin/17-api-client-deleted.png)

## Update the regional reference list

**Master Wilayah** is the geographic reference used to validate province, regency or city, district, and village names during imports.

1. Open **Master Wilayah** and check **Pembaruan terakhir**.
2. Under **File CSV terbaru**, choose the complete, updated `desa.csv`. The CSV needs the columns `nama_provinsi`, `nama_kab_kota`, `nama_kecamatan`, and `nama_desa`. Check the file size limit beneath the picker. Importing the file replaces the entire current reference list.
3. Click **Unggah dan perbarui** and wait for the page to reload. Check the number of unique regions updated and the new **Pembaruan terakhir** timestamp.
4. If an error appears, read the explanation, correct the CSV, and upload it again. A single invalid row cancels the update.

![Master Wilayah CSV upload form](../images/admin/18-master-wilayah.png)

![Master Wilayah success message and updated timestamp](../images/admin/19-master-wilayah-updated.png)

## Activate reporting templates

Use the template management pages when the reporting workbook structure or reference choices change. Use [the monthly upload page](#download-submit-and-correct-monthly-workbooks) when submitting a filled monthly report.

### Monthly template

1. Open **Template Data Bulanan** in the sidebar.
2. Under **Unggah versi terbaru**, choose the **Satker** and select its Excel template in **File template Excel**. The picker accepts `.xlsx` and `.xls` up to the displayed size limit.
3. Click **Unggah dan aktifkan**. Wait for the message confirming activation. The new version takes effect for that Satker immediately. Earlier versions stay linked to historical data.
4. Check **Template aktif** for the Satker, active version, number of sheets and data columns, reference values, and uploader. If the workbook is rejected, use the error near **File template Excel** to identify what to correct.

![Monthly template upload form](../images/admin/20-monthly-template-management.png)

![Activated monthly template and its sheet and column counts](../images/admin/21-monthly-template-active.png)

### Quarterly template

1. Open **Template Data Triwulan** in the sidebar.
2. Choose the **Satker** and select an Excel template in **File template Excel**. The workbook must have one visible data sheet. Its name identifies the dataset, for example `MASYARAKAT_DILATIH`. Check the supported formats and size limit under the file picker.
3. Click **Unggah dan aktifkan**. In **Template aktif**, verify the Satker, dataset, version, and reference count. Earlier versions remain available for historical periods.
4. If you see an upload error, check the workbook layout and visible sheet name, then try again. The Pusat operator handles quarterly workbook submissions for the Satker.

![Quarterly template upload form](../images/admin/22-quarterly-template-management.png)

![Activated quarterly template and its dataset code](../images/admin/23-quarterly-template-active.png)

## Extend the monthly upload window

1. Open **Jadwal Bulanan**. Check **Periode**, **Status**, and **Batas akhir**. For Pusat accounts, monthly uploads open on the 1st at 00.00 and normally close on the 15th at 23.59, using the time zone shown on this page.
2. If the current period needs extra time, click **Perpanjang waktu sampai tanggal 18**. The new cutoff is 23.59 on the 18th. The button applies the change immediately to the current period.
3. Check the confirmation, new cutoff, and **Diperpanjang +3 hari**. The page records who applied the extension and when. The Admin monthly upload workflow can submit current or past periods outside the Pusat window.

![Monthly upload schedule before extending the deadline](../images/admin/24-monthly-schedule.png)

![Monthly upload schedule extended to the 18th](../images/admin/25-monthly-schedule-extended.png)

## Download, submit, and correct monthly workbooks

### Choose a period and download the workbook

1. Open **Data Bulanan**, then click **Template dan unggah data**.
2. Choose **Satker**, **Bulan**, and **Tahun**. Select the current month or an earlier one and click **Tampilkan periode**.
3. Verify the Satker and period in the template panel. If it shows **Template aktif belum tersedia**, click **Kelola template bulanan** and activate the appropriate workbook first.

![Admin monthly download and upload period selector](../images/admin/26-monthly-upload-period.png)

4. Click **Unduh template kosong** to download a blank workbook for the selected period. When **Unduh data bulan lalu** is visible, you can start with a workbook prefilled with compatible data from the previous month. Review and update those values for the target period.

![Selected monthly period with both workbook download choices](../images/admin/27-monthly-upload-template.png)

### Fill and submit the workbook

1. Open the downloaded Excel workbook. In each sheet you need to report, fill the **Tabel Data** on the left starting at row 5. Keep the sheet names and row 4 headers as provided. Use the dropdowns for reference columns and save as `.xlsx`.
2. Back in PRADATA-MQ, confirm **Tujuan unggah** shows the correct Satker and period. Choose the file under **Workbook yang sudah diisi**, check the size limit, and click **Kirim ke antrean impor**.
3. When the app says the file was accepted, look for **Menunggu** or **Diproses** in **Riwayat pemrosesan**. Click **Cek status** to refresh. The app replaces data for that period only after the whole workbook passes validation.

![Filled workbook selected and ready to send to the import queue](../images/admin/28-monthly-workbook-selected.png)

![Monthly workbook waiting in the import queue](../images/admin/29-monthly-upload-queued.png)

### Correct a failed import

1. In **Riwayat pemrosesan**, read the error for the upload marked **Gagal**.
2. If **Unduh berkas kerja (Excel)** appears, download and open the workbook. Use the messages in the `gagal_import` column to correct the indicated rows. Keep the rest of the workbook intact so you can send the complete report again.
3. If the link is absent, use the displayed error to fix the original workbook or start from a fresh template for the same period.
4. Upload the corrected workbook for the same Satker and period. Click **Cek status** until the new entry shows **Berhasil**, then open **Data Bulanan** to review the results.

![Failed monthly import with a working-file download link](../images/admin/30-monthly-upload-working-file.png)

![Successful re-upload above the earlier failed attempt](../images/admin/31-monthly-upload-success.png)

## View and export monthly data

![Monthly report filters before choosing a Satker](../images/admin/32-monthly-data-filters.png)

1. Open **Data Bulanan**. Choose **Satker** and wait for the **Tahun** choices to load. Choose the year, wait for **Bulan** to load, then choose the month and click **Tampilkan data**. The filters list periods with successful imports. If a period is missing, use the dashboard or **Cek status** to check the original upload.
2. In **Pilih tabel data**, select **Nama tabel** and click **Tampilkan tabel**. The pivot table groups values into rows and columns. Scroll horizontally for additional columns and use pagination below the table when available.

![Monthly report period, table selector, and pivot results](../images/admin/33-monthly-data-results.png)

3. If a cell shows **Duplikat**, use **Data duplikat** below the table to find the source row numbers. Correct the source workbook and submit it again for the same period if those rows are unintended.
4. Click **Export ke Excel** to download the selected table for this Satker and period. Change **Nama tabel** and click **Tampilkan tabel** again before exporting a different table.
5. Click **Reset filter** to start a new search.

![A different table selected and ready for Excel export](../images/admin/34-monthly-data-table-export.png)

## View and export quarterly data

1. Open **Data Triwulanan**. Choose **Satker**, wait for the **Tahun** choices, then choose the year and **Triwulan**. The list is based on successfully imported quarterly reports.
2. Click **Tampilkan data**. Check the dataset name, Satker, year, and quarter above the table. If there is no matching period, check the Satker’s quarterly import history on **Dashboard**.

![Quarterly report filters before choosing a Satker](../images/admin/35-quarterly-data-filters.png)

3. Scroll the table horizontally to see original data and the KUSUKA columns. Use the page controls when available. If a row includes a certificate link, click it to open the certificate in another tab.
4. Click **Export ke Excel** to download the selected quarterly dataset, including its KUSUKA columns. Use **Reset filter** to start over.

![Quarterly dataset results and Excel export action](../images/admin/36-quarterly-data-results.png)

![Quarterly table scrolled right to show the KUSUKA lookup status](../images/admin/37-quarterly-data-kusuka-columns.png)

## Monitor and retry KUSUKA enrichment

KUSUKA enrichment adds lookup results associated with the NIK (national identification number) in a quarterly report.

1. Open **Enrichment KUSUKA**. The cards count cached lookups by status: **Ditemukan** (`FOUND`), **Tidak ditemukan** (`NOT_FOUND`), **Menunggu** (`PENDING`), and **Gagal** (`ERROR`).
2. In **Aktivitas cache terbaru**, check the latest lookups, retry counts, and last check times. If **Kredensial belum tersedia** appears and the retry button is disabled, ask the person who manages your installation to configure the KUSUKA connection.

![KUSUKA monitoring page with retry disabled because credentials are missing](../images/admin/38-kusuka-enrichment.png)

3. When the connection is configured, click **Jalankan Ulang Enrichment**. The app queues eligible quarterly submissions for another check of NIKs marked `NOT_FOUND` or `ERROR`. It skips previously found NIKs.
4. Read the message above the page. It tells you how many submissions were queued or whether there were any eligible records. After the queued work runs, revisit this page for updated lookup statuses and **Data Triwulanan** for the report results.

![Configured KUSUKA monitoring page with a sample lookup eligible for retry](../images/admin/39-kusuka-configured.png)

![KUSUKA message confirming that a retry was queued](../images/admin/40-kusuka-retry-queued.png)

## Check Admin access and sign out

- If you need to confirm that your session has Admin access, open `/admin-area` on your PRADATA-MQ site while signed in. **Akses terverifikasi** confirms the role check.

![Admin access verification screen](../images/admin/41-admin-area.png)

- When finished, click **Keluar** in the top-right corner. The sign-in page reappears.

![Sign-in page after signing out](../images/admin/42-logout.png)
