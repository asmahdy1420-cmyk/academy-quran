/** The first word of a name ("Yousef's journey"). */
export function firstName(name: string): string {
  return name.trim().split(/\s+/)[0] ?? name;
}
