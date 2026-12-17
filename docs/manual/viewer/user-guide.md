# PRADATA-MQ Viewer user guide

Use your Viewer account to browse and export monthly reports for a **Satker** (reporting unit). The dashboard groups reports by Satker, and **Data Bulanan** lets you choose a period and table. The populated screenshots in this guide use sample data.

- [Sign in](#sign-in)
- [Browse reports from the dashboard](#browse-reports-from-the-dashboard)
- [Find a report using filters](#find-a-report-using-filters)
- [Choose and read a table](#choose-and-read-a-table)
- [Download a table in Excel](#download-a-table-in-excel)
- [Use the menu on a phone](#use-the-menu-on-a-phone)
- [Verify Viewer access](#verify-viewer-access)
- [Sign out](#sign-out)

## Sign in

1. Open the PRADATA-MQ address provided by your organization. The local installation used for this guide is [http://127.0.0.1:8002](http://127.0.0.1:8002).
2. Enter your email address in **Alamat email** and your password in **Kata sandi**.
3. If you want to stay signed in on a private device, select **Ingat saya di perangkat ini**.
4. Click **Masuk ke PRADATA-MQ**. You should see **Dashboard** and **Viewer** below your name in the sidebar.

![Sign-in form with email and password fields and the Masuk ke PRADATA-MQ button](../images/viewer/01-login.png)

If you see **Email, kata sandi, atau status akun tidak valid**, check your email and password. If the message persists, ask your administrator to confirm that your account is active.

## Browse reports from the dashboard

1. Open **Dashboard** in the sidebar. Find the section for **PUSLUH**, **PUSLAT**, **PUSDIK**, or **PUSSS**.
2. Read **Periode** as month and year. For example, **11/2026** means November 2026. **Waktu upload** shows when the file was submitted. The most recent reporting periods appear first.
3. If a section says **Belum ada data bulanan yang berhasil masuk ke database**, that Satker has no successfully imported monthly reports yet.

![Viewer dashboard with four Satker sections and no imported reports](../images/viewer/02-dashboard-empty.png)

4. If you see page numbers or arrows below a Satker section, use them to find older reports. Each Satker shows up to 10 entries per page and has its own page controls.

![Viewer dashboard with monthly reports and Lihat links for PUSLUH and PUSLAT](../images/viewer/05-dashboard-with-reports.png)

![Page two of the PUSLAT dashboard section showing older reports](../images/viewer/06-dashboard-older-reports.png)

5. Click **Lihat** beside the period you want. If the **Aksi** column is offscreen, scroll right inside the Satker table to find it. **Data Bulanan** opens with that Satker and period selected and displays the first table. Scroll to **Pilih tabel data** to check the Satker code, reporting period, and template version.

![November 2026 PUSLAT report opened from the dashboard, with the first table and duplicate details](../images/viewer/07-dashboard-report-and-duplicates.png)

## Find a report using filters

1. Click **Data Bulanan** under **Pelaporan** in the sidebar.
2. Under **Penelusuran data bulanan**, choose a reporting unit from **Satker**. Wait for **Tahun** to load. Choose a year, wait for **Bulan** to load, then choose a month.

![Data Bulanan before a Satker, year, or month is selected](../images/viewer/03-monthly-data-filters.png)

3. Click **Tampilkan data**. The app displays the report and its first table. If the same Satker and period were imported more than once, you see the latest successful import.

![PUSLAT, 2026, and November selected before applying the filters](../images/viewer/08-monthly-period-selected.png)

4. To switch to a different Satker, choose it and select the year and month again. To start over, click **Reset filter**. This clears the Satker, year, month, and displayed report.

The year and month lists reflect successful imports. If the year list contains only **Pilih tahun**, the selected Satker has no successfully imported monthly data. If a specific month is missing, check that you chose the intended Satker and year. Ask your reporting operator whether the report has been imported if you still cannot find it. If the app says it could not load the period choices, select the Satker or year again as prompted.

![PUSDIK selected while Tahun shows only the placeholder because there are no imported periods](../images/viewer/04-no-periods-for-satker.png)

## Choose and read a table

1. Under **Pilih tabel data**, choose a **Nama tabel**. Click **Tampilkan tabel** to apply the choice. Check that the heading below the selector matches the table you chose.

![A different table selected under Nama tabel before clicking Tampilkan tabel](../images/viewer/09-table-selected.png)

2. Read **Nilai** to see what the cells measure and **Kategori**, when shown, to see how the columns are grouped. To find a value, follow the row label on the left and the column headings above the cell. For a table with stacked column headings, read each heading from top to bottom.

![Selected sample table showing participant counts by class and training wave](../images/viewer/10-selected-table-results.png)

3. If the table is wider than the screen, scroll sideways inside it. On a touchscreen, swipe left or right inside the table. If the table has more than 50 rows, use the page numbers or arrows below it to see more rows for the same table.

![Table scrolled to the right with page numbers and the next-page arrow below](../images/viewer/11-table-pagination-and-scroll.png)

4. If a cell shows **Duplikat**, more than one row in the uploaded workbook maps to that cell. Look for **Data duplikat** below the table and note the row label, category, and original Excel row numbers. Share those details with the reporting operator if the source needs correcting. The first PUSLAT table in the [dashboard example](#browse-reports-from-the-dashboard) shows this message.
5. If you see **Tabel ini tidak memiliki baris data**, the report exists and the selected table has no rows. Try another table in **Nama tabel** or choose a different reporting period.

![An imported reporting period with a selected table that contains no rows](../images/viewer/13-table-with-no-rows.png)

## Download a table in Excel

1. Check the Satker and period under **Pilih tabel data** and confirm the displayed table heading. If you just changed **Nama tabel**, click **Tampilkan tabel** first.
2. Click **Export ke Excel**. The download includes all rows of the displayed table, even if you are on page two or later. For another table in the same period, select it, display it, and export it separately.

![Page two of a monthly table with the Export ke Excel control above the results](../images/viewer/12-table-page-two-and-export.png)

3. Open your browser’s downloads and select the **.xlsx** file. Its name includes the Satker code, year, month, and worksheet code. For example, `PRADATA-MQ-Bulanan-PUSLAT-2026-11-DATA_02.xlsx` is the second sample table for PUSLAT in November 2026.
4. In Excel, check the table title and **Periode** at the top of the worksheet. If the table contains duplicates, open the workbook’s **Keterangan** tab (or **Keterangan Duplikat** if the main worksheet already uses the name **Keterangan**) for the source row numbers.

## Use the menu on a phone

1. Tap the ☰ **Buka navigasi** button next to the page title.
2. Tap **Dashboard** or **Data Bulanan**. To close the menu and stay on the same page, tap the shaded area outside it.

![Open mobile navigation showing Dashboard and Data Bulanan](../images/viewer/14-mobile-navigation.png)

## Verify Viewer access

1. While signed in, add `/viewer-area` to your organization’s PRADATA-MQ address. For the local installation, open [http://127.0.0.1:8002/viewer-area](http://127.0.0.1:8002/viewer-area).
2. Look for **Area Viewer** and **Akses terverifikasi**. Return to **Dashboard** or **Data Bulanan** from the sidebar.

![Area Viewer showing Akses terverifikasi](../images/viewer/15-viewer-area.png)

Viewer access covers monthly report browsing and export. PRADATA-MQ reserves quarterly reporting, template downloads, uploads, and administration for other roles. If you follow a link to one of those areas and see **403 Forbidden**, return to **Data Bulanan**.

## Sign out

1. Click **Keluar** in the top-right corner.
2. The sign-in screen appears again. On a shared device, do this before you close the browser.

![PRADATA-MQ sign-in screen after signing out](../images/viewer/16-signed-out.png)
