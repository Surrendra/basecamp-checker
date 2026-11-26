/** Keep the dropdown in the dialog's top layer without using its scrolling box as the offset parent. */
export function dropdownParent(select, body) {
  if (!select.closest("dialog")) return body;

  const field = select.parentElement;
  field.classList.add("relative");
  return field;
}
