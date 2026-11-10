import dayjs from 'dayjs'

export function estimatePatientBirthDate(years: number, months = 0) {
  if (
    !Number.isInteger(years) ||
    years < 0 ||
    years > 150 ||
    !Number.isInteger(months) ||
    months < 0 ||
    months > 11
  )
    return null
  return dayjs()
    .subtract(years * 12 + months, 'month')
    .format('YYYY-MM-DD')
}

export function getPatientAgeParts(
  patient:
    | {
        birth_date?: string | null
        birthDate?: string | null
        real_time_age?: number | null
        age?: number | null
        age_months?: number | null
      }
    | null
    | undefined
) {
  if (!patient) return null
  const birthDate = patient.birth_date || patient.birthDate
  if (birthDate) {
    const birth = dayjs(birthDate)
    const today = dayjs()
    if (birth.isValid() && !birth.isAfter(today, 'day')) {
      const totalMonths = today.diff(birth, 'month')
      return { years: Math.floor(totalMonths / 12), months: totalMonths % 12 }
    }
  }
  const age = patient.real_time_age ?? patient.age
  if (age !== null && age !== undefined && Number.isFinite(Number(age)) && Number(age) >= 0) {
    return { years: Math.floor(Number(age)), months: Number(patient.age_months ?? 0) % 12 }
  }
  return null
}
