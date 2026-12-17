# PRADATA-MQ Pusat user guide

Use this guide to submit monthly and quarterly reports, correct Excel imports, and export data for your reporting unit. PRADATA-MQ calls your reporting unit a **Satker**. Your account determines which Satker you can work with. Most screenshots show PUSLAT and use sample data. Your Satker may have different datasets, templates, and table names.

- [Sign in and check the dashboard](#sign-in-and-check-the-dashboard)
- [Submit a monthly report](#submit-a-monthly-report)
- [View and export monthly data](#view-and-export-monthly-data)
- [Submit a quarterly report](#submit-a-quarterly-report)
- [Check links after a quarterly import](#check-links-after-a-quarterly-import)
- [View and export quarterly data](#view-and-export-quarterly-data)
- [Verify Pusat access and sign out](#verify-pusat-access-and-sign-out)

## Sign in and check the dashboard

1. Open the PRADATA-MQ address provided by your organization.
2. Enter your email in **Alamat email** and your password in **Kata sandi**. On a private device, you can select **Ingat saya di perangkat ini** to stay signed in.
3. Click **Masuk ke PRADATA-MQ**. If an error appears, check your email and password. Ask your administrator to verify that your account is active if you still cannot sign in.

![PRADATA-MQ sign-in form](../images/pusat/01-login.png)

4. On **Dashboard**, check your Satker and the ten most recent uploads of each type. Under **Status impor**, **Menunggu** means queued, **Diproses** means processing, **Berhasil** means imported, and **Gagal** means the import failed. See **Baris / progres** and **Keterangan** for counts and errors.
5. Quarterly history also shows **Enrichment** for KUSUKA lookup processing and **Tautan** for the link check. Scroll the table horizontally to see columns that do not fit.
6. Click **Manajemen Data Bulanan** or **Manajemen Data Triwulan** to open the report page. You can also use **Data Bulanan** and **Data Triwulanan** in the sidebar. On a narrow screen, use the **Buka navigasi** menu button to show the sidebar.

![Pusat dashboard before any reports have been uploaded](../images/pusat/02-dashboard.png)

![Pusat navigation opened on a narrow screen](../images/pusat/32-mobile-navigation.png)

![Monthly and quarterly import history for PUSLAT](../images/pusat/27-dashboard-with-import-history.png)

## Submit a monthly report

### Check the schedule and download a workbook

1. Open **Data Bulanan** and click **Template dan unggah data**. The link is available even when there are no reports yet.
2. Check **Periode tersedia**, **Batas unduh dan unggah**, and the schedule badge. Your Satker and the current month are set automatically. The window opens on the 1st at 00.00 WIB and usually closes on the 15th at 23.59 WIB. An administrator can extend it to the 18th at 23.59 WIB. Use the cutoff displayed on the page.
3. If you see **Jadwal tertutup**, new template downloads and submissions are closed. You can still view the processing history and previously imported reports. If you see **Template aktif belum tersedia**, ask your administrator to activate a template for your Satker.

![Monthly template page showing the closed reporting window](../images/pusat/04-monthly-window-closed.png)

4. When the window is open and a template is active, click **Unduh template kosong**. If **Unduh data bulan lalu** appears, you can download a workbook for the current month prefilled with compatible data from the previous month. Review and update the carried-over values.

![Open monthly reporting window with both workbook download options](../images/pusat/07-monthly-template-open.png)

### Fill the workbook and send it for import

1. Open the downloaded file in Excel. On each sheet you need to report, enter data in the **Tabel Data** on the left, starting at row 5. Keep the sheet names, row 4 headers, and reference tables in place.
2. Use the dropdowns in reference columns and save the workbook as **.xlsx**.
3. Back under **Unggah data bulanan**, check the reporting period, template version, and size limit shown below **Workbook yang sudah diisi**. Select the workbook and confirm the filename.

![Filled monthly workbook selected for the current reporting period](../images/pusat/08-monthly-file-selected.png)

4. Click **Kirim ke antrean impor**. Find the new entry by its period and submission time in **Riwayat pemrosesan**.
5. Click **Cek status** to refresh until the entry shows **Berhasil** or **Gagal**. A successful import replaces the previous data for the period. Send the complete report even when you are correcting only a few rows.

![Monthly workbook accepted and waiting in the import queue](../images/pusat/09-monthly-upload-queued.png)

### Correct a failed monthly import

1. Read the error in the **Gagal** entry. If **Unduh berkas kerja (Excel)** appears, download the working file. Open it in Excel and use the messages in **gagal_import** to correct the indicated rows. Keep the other rows so you can send the complete report.
2. If the link is absent, use the displayed error to fix the original workbook or start again with the active template.

![Failed monthly import with a row validation error and a working-file download](../images/pusat/10-monthly-working-file.png)

3. Save the corrected workbook. Select it under **Workbook yang sudah diisi** while the same period is still open, then click **Kirim ke antrean impor**.

![Corrected monthly workbook selected for resubmission](../images/pusat/11-monthly-corrected-workbook.png)

4. Click **Cek status** and check the new entry. Once it shows **Berhasil**, open **Data Bulanan** to review the report.

![Successful monthly resubmission above the earlier failed upload](../images/pusat/12-monthly-import-success.png)

## View and export monthly data

1. Open **Data Bulanan**. **Satker** is set to your unit. The page starts with the latest available period when successful imports exist. To change the period, choose **Tahun**, wait for **Bulan** to load, choose a month, and click **Tampilkan data**.
2. The filters list periods with successful imports. If your period is missing, check its status on **Dashboard** or use **Cek status** on the upload page.

![Monthly data search before the Satker has any successful imports](../images/pusat/03-monthly-data-empty.png)

![Monthly report filters with a year and month selected](../images/pusat/13-monthly-data-filters.png)

3. Under **Pilih tabel data**, select **Nama tabel** and click **Tampilkan tabel**. Check how the results are grouped by the row and column headings. Scroll horizontally for more columns and use the page controls if available.
4. If a cell shows **Duplikat**, look under **Data duplikat** for the source Excel row numbers. If those entries were unintended, fix the complete source workbook and resubmit it for the same period while uploads are available.
5. Click **Export ke Excel** to download the selected table. To export a different table, select it and click **Tampilkan tabel** first. **Reset filter** returns to the default view for your Satker.

![Selected monthly table with results and the Excel export button](../images/pusat/14-monthly-table-export.png)

![Monthly results marking a duplicate cell and listing the source Excel rows](../images/pusat/33-monthly-duplicate-details.png)

## Submit a quarterly report

### Choose a reporting period and download a workbook

1. Open **Data Triwulanan** and click **Template dan unggah data**. Check **Dataset aktif** and the template version. If **Template aktif belum tersedia** appears, ask your administrator to activate a template. If the app says the dataset has no standard import table, ask your administrator which dataset to use.

![Quarterly template page when no template has been activated](../images/pusat/06-quarterly-template-unavailable.png)

2. In the top download panel, enter **Tahun** and choose **Triwulan**. Triwulan 1 covers January to March, 2 covers April to June, 3 covers July to September, and 4 covers October to December.
3. Click **Unduh template kosong**. The chosen period appears in row 2 of the workbook. The file includes the current reference lists and Excel dropdowns.

![PUSLAT quarterly dataset and the period selected for a blank template](../images/pusat/15-quarterly-template-period.png)

4. To reuse data from the preceding quarter, select the target period and wait for **Unduh data triwulan lalu**. The button appears when compatible data is available. Review and update the carried-over values before submitting. For Triwulan 1, the preceding quarter is Triwulan 4 of the previous year.

![Quarterly template with the previous-quarter download option available](../images/pusat/21-quarterly-previous-data.png)

### Fill the workbook and send it for import

1. Open the workbook in Excel. Enter data in the rows below the template’s headings and column numbers. Keep the sheet name, headers, and column order. Use the dropdowns for reference fields and fill in the required geographic fields. Enter the required **NIK** as text with exactly 16 digits so Excel preserves any leading zeroes.
2. For **KELOMPOK_DISULUH**, fill in the profile, endorsement, and classification certificate links. Use complete HTTP or HTTPS addresses and a different URL for each required link across the report.
3. Save the workbook. Under **Unggah data triwulanan**, set **Tahun** and **Triwulan** again. These are separate from the download controls. Match the upload period to the workbook, select it under **Workbook yang sudah diisi**, and check the displayed size limit.

![Quarterly upload form with the target year, quarter, and workbook selected](../images/pusat/16-quarterly-file-selected.png)

4. Click **Kirim ke antrean impor**. Find the dataset and period in **Riwayat pemrosesan** and click **Cek status** until the import finishes. A successful import replaces the previous report for the same dataset and period after all rows pass validation.

![Quarterly workbook accepted and waiting in the import queue](../images/pusat/17-quarterly-upload-queued.png)

### Correct a failed quarterly import

1. Read the error in the **Gagal** entry. If **Unduh berkas kerja (Excel)** appears, download the workbook. Find the filled **gagal_import** cells and correct the data described in each message. If the link is absent, use the displayed error to correct the original workbook or start from a fresh template.

![Failed quarterly import showing an invalid NIK and a working-file download](../images/pusat/18-quarterly-working-file.png)

2. Save the complete corrected workbook. The upload form can return to the current quarter when the page reloads. Set **Tahun** and **Triwulan** back to the period of the failed report, select the corrected file, and click **Kirim ke antrean impor**.

![Corrected quarterly workbook selected for the original reporting period](../images/pusat/19-quarterly-corrected-workbook.png)

3. Click **Cek status**. When the new entry shows **Berhasil**, open **Data Triwulanan** to verify the published rows.

![Quarterly resubmission successfully imported](../images/pusat/20-quarterly-import-success.png)

## Check links after a quarterly import

1. Under **Template dan unggah data**, find a **Berhasil** entry in **Riwayat pemrosesan** and look under **Pemeriksaan tautan**. The automatic reachability check applies to **KELOMPOK_DISULUH** and checks whether its submitted document URLs can be opened.
2. If **Ada tautan bermasalah** appears, expand **Lihat rincian tautan bermasalah**. Use the row label, column, URL, and reason to locate the problem. If the URL itself needs correction, edit the complete Excel workbook and upload it again for that period. If the same URL is accessible again, you can recheck the existing upload.

![PUSLUH link-check details identifying an inaccessible document URL](../images/pusat/28-quarterly-broken-link-details.png)

![PUSLUH link-check results after the corrected workbook was imported](../images/pusat/29-quarterly-corrected-links.png)

3. Click **Periksa ulang tautan** to queue a new check. Click **Cek status** to refresh. The check can move from **Menunggu** to **Diperiksa**, then to **Tautan valid** or **Ada tautan bermasalah**. For datasets without an automatic reachability check, a manual recheck can finish with **Tautan valid** without checking any URLs.

![PUSLAT confirmation that a manual link recheck was queued](../images/pusat/22-quarterly-link-recheck-queued.png)

![PUSLAT status after refreshing the completed recheck](../images/pusat/23-quarterly-link-recheck-complete.png)

## View and export quarterly data

1. Open **Data Triwulanan**. **Satker** is set to your unit. The page starts with the latest available period if successful imports exist. To change it, select **Tahun**, wait for **Triwulan** to load, choose a quarter, and click **Tampilkan data**.
2. If your period is missing, use **Dashboard** or **Cek status** on the upload page to verify that the import succeeded.

![Quarterly data search before any successful imports](../images/pusat/05-quarterly-data-empty.png)

![Quarterly report filters with the Satker and period selected](../images/pusat/24-quarterly-data-filters.png)

3. Check the dataset name, period, and row count above the results. Scroll horizontally for the remaining columns, including the KUSUKA results. Use the page controls if they appear below the table. If a certificate appears as a link, click it to open it in another tab.

![Quarterly report results with the dataset and Excel export button](../images/pusat/25-quarterly-results-export.png)

![Quarterly table scrolled to the KUSUKA columns](../images/pusat/26-quarterly-report-extra-columns.png)

![Second page of quarterly results with page controls below the table](../images/pusat/34-quarterly-report-pagination.png)

4. Click **Export ke Excel** to download the selected dataset with its KUSUKA columns. Click **Reset filter** to return to the default view for your Satker.

## Verify Pusat access and sign out

- To check your account’s role, open **/pusat-area** on the same PRADATA-MQ site while signed in. **Akses terverifikasi** on **Area Pusat** confirms your access.

![Area Pusat showing verified access](../images/pusat/30-pusat-area.png)

- When finished, click **Keluar** in the top-right corner. The sign-in page reappears.

![Sign-in page after signing out](../images/pusat/31-logout.png)
