/**
 * The letter in front of a choice: A, B, C… in English, ক, খ, গ… in Bangla,
 * as a Bangladeshi exam paper labels its options.
 *
 * The alphabet is a catalog string (`quiz.option_letters`, comma-separated) so
 * a locale decides its own; a position past the end falls back to its number.
 */
export function optionLetter(
  t: (key: string) => string,
  n: (value: number) => string,
  position: number,
): string {
  const letters = t('quiz.option_letters').split(',')

  return letters[position]?.trim() || n(position + 1)
}
