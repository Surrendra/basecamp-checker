export function refreshTable(table) {
  table.ajax.reload(() => {
    const info = table.page.info();
    if (info.page > 0 && info.start >= info.recordsDisplay)
      table.page("last").draw("page");
  }, false);
}
