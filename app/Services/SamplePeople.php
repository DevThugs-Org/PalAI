<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Invented names and contact details for sample farmers. The same number always gives the same person. */
class SamplePeople
{
    private const GIVEN = 'Abelardo Adela Adelina Adolfo Adoracion Agapito Agnes Agustin Aida Aileen Aladino Alberto Aldrin Alejandra Alexis Alfonso Alfredo Alicia Alma Almira Alvin Amado Amalia Amelia Amparo Anabelle Analyn Anastacio Andrea Andres Angelica Angelito Anita Annabel Anselmo Antonina Antonio Apolinario Apolonia Araceli Arcadio Archie Ariel Aris Arlene Armando Arnel Arnulfo Arsenio Artemio Arturo Asuncion Augusto Aurelia Aurora Avelino Baltazar Beatriz Belinda Benedicto Benigno Benjamin Bernadette Bernardo Bernie Bienvenido Blesilda Bonifacio Brenda Brigida Candida Caridad Carlito Carlos Carmelita Carolina Catalina Cecilia Celestino Celia Cesar Charito Cherry Christian Cipriano Clarita Claudio Clemente Concepcion Conchita Conrado Constancia Consuelo Corazon Cornelio Cresencia Crisanto Crispin Cristina Cristopher Dalisay Damian Danilo Dario Delfin Delia Demetrio Dennis Dexter Diana Dindo Dionisio Divina Dolores Domingo Dominador Donato Dorotea Edgardo Edilberto Edita Edmundo Eduardo Edwin Efren Elena Eleuterio Eliseo Elizabeth Elmer Elpidio Elvira Emerita Emiliano Emilio Emma Encarnacion Enrico Epifania Erlinda Ernesto Erwin Esmeralda Esperanza Estela Estrella Eufemia Eugenio Eulalia Eusebio Eva Evangeline Evelyn Exequiel Fe Federico Felicidad Felicitas Felipe Felisa Felix Fermin Fernando Fidel Filomena Flora Florante Florencio Florentina Flordeliza Fortunato Francisca Francisco Fredelyn Gaudencio Gavino Gemma Generoso Genoveva Gerardo Geronimo Gilbert Gina Glenda Gloria Gorgonio Graciano Gregoria Gregorio Grace Guillermo Hazel Helen Henry Herminia Hernani Hilario Honorata Honorio Iluminada Imelda Ines Inocencia Irene Irma Isabel Isagani Isidro Ismael Jaime Janet Jasmin Jennifer Jerome Jerry Jesusa Jocelyn Joel Jonathan Jose Josefa Josefina Josephine Joselito Jovencio Juanita Juanito Julieta Julio Julita Junrey Justina Karen Kristine Larry Laura Laureano Leandro Leonardo Leonora Leticia Leopoldo Liberty Librada Ligaya Lilia Lilibeth Linda Lito Loida Lolita Lorenzo Loreto Lorna Lourdes Luciano Lucila Lucita Luis Luisa Lutgarda Luz Luzviminda Macario Magdalena Manolito Manuel Marcelina Marcelo Marcial Margarita Mariano Maribel Maricel Marilou Marilyn Mario Marissa Maritess Marivic Marlon Marvin Mateo Matilde Mauricio Maximo Melanie Melchor Melinda Mercedes Merlinda Michelle Miguela Milagros Minda Modesto Monica Myrna Nanette Narciso Natividad Nelia Nelson Nemesio Nenita Nestor Nicanor Nicolas Nida Nilda Nimfa Noel Nora Norberto Norma Norman Octavio Ofelia Olivia Orlando Oscar Pablo Pacita Paquito Pascual Patricio Paulina Pedro Perfecto Perla Pilar Placido Policarpio Ponciano Porfirio Precy Primitivo Priscilla Prudencio Purificacion Quirino Rafael Ramil Raquel Raul Raymundo Rebecca Regina Reynaldo Remedios Renato Restituto Rhodora Ricardo Richard Rizalina Roberto Rochelle Rodolfo Rodrigo Rogelio Rolando Romulo Ronaldo Rosalinda Rosario Rosendo Rowena Ruben Rufino Salome Salvador Samuel Santiago Saturnino Sebastian Segundina Serafin Sergio Severino Sheila Silvestre Simeon Socorro Sofia Soledad Sonia Susana Sylvia Tarcila Teodora Teodoro Teofilo Teresita Thelma Tomas Trinidad Ursula Valentin Venancio Veronica Vicente Victoria Victorino Vilma Vincent Violeta Virgilio Virginia Vivian Wenceslao Wilfredo Wilma Yolanda Zenaida Zosimo';

    private const ADDITIONAL = 'Aaron Abigail Abraham Achilles Ada Adrian Adriana Agatha Aimee Alan Albert Alden Alessandra Alex Alexia Allan Allen Alyssa Amanda Amber Andre Angelo Anika Anna Annabelle Anne Anthony Anton April Arnold Arthur Ashley Ashton Audrey Austin Avery Axel Bea Beatrice Bianca Billy Blake Bradley Brandon Brent Brian Brianna Bruce Bryan Camille Carla Carmen Cassandra Catherine Cecile Charles Charlotte Chelsea Chloe Chris Christina Christine Christopher Claire Clara Clarissa Claudia Cleo Clint Cody Colin Colleen Conrad Craig Cynthia Daniel Daniela Danielle Daryl Dave David Dawn Dean Deborah Derek Diane Dominic Dominique Donna Doris Dorothy Douglas Dylan Eden Edgar Edith Edmund Edward Elaine Eleanor Ella Ellen Emily Eric Erika Esther Ethan Eugene Faith Felicia Fiona Frances Francis Frank Frederick Gabrielle Gabriel Gary George Gerald Greg Hannah Harold Holly Ian Isaac Isabella Ivan Jack Jackson Jacob James Jasmine Jason Jay Jean Jeremy Jessica Jill Joan Joanna John Joseph Joshua Joy Juan Julia Julian Justin Kate Katherine Kathleen Kelly Kevin Kim Kyle Lauren Leo Liam Lily Lisa Logan Louis Lucas Luke Maria Mark Matthew Megan Michael Nicole Patrick Paul Peter Philip Rachel Ryan Sarah Sophia Stephen Thomas William Zachary Angeline Belle Beryl Betty Beverly Bob Bobby Bonnie Byron Caleb Calvin Cameron Candice Carl Carol Caroline Casey Cedric Charlene Chester Clarice Clark Clifford Cole Connor Daisy Daphne Darren Denise Diego Drake Duncan Elijah Eliza Elsie Elvis Enzo Ernest Evan Ezekiel Felicity Franco Georgia Geraldine Graham Hailey Harry Hayden Hector Hope Hugh Hugo Hunter Ingrid Isaiah Ivy Jackie Jade Jared Jasper Javier Jayden Jeff Jenna Jesse Jim Joanne Joey Jordan Jorge Judith Julie Kai Karl Katrina Keith Kenneth Kent Kimberly Lance Lara Lawrence Leah Lennard Leonard Leslie Lester Lindsay Lloyd Loren Louise Lucy Lydia Lynette Mackenzie Madeleine Mae Maggie Marco Marcus Margaret Marie Marjorie Martin Mason Max Melissa Mia Miranda Molly Nathan Neil Nicholas Nina Noah Oliver Owen Patricia Phoebe Quinn Ray Robert Robin Rose Ruby Russell Sabrina Samantha Sandra Sara Scott Sean Selena Shane Sharon Simon Stella Stephanie Steven Summer Susan Taylor Teresa Tiffany Timothy Tina Trevor Tristan Vanessa Victor Walter';

    private const FAMILY = 'Abad Abella Acosta Aguilar Alcantara Alvarado Amores Andrade Angeles Aquino Arellano Arreza Asis Avila Bacani Balagtas Ballesteros Bautista Belmonte Beltran Bernal Bonifacio Borromeo Bustamante Caballero Cabrera Cadiz Calderon Camacho Canlas Carpio Casas Castillo Castro Catalan Cervantes Concepcion Cordero Cortez Cuevas Dacanay David Delgado Diaz Dizon Domingo Dumagat Duran Elizalde Enriquez Escobar Espina Espinosa Estrada Fajardo Falcon Feliciano Fernando Flores Francisco Fuentes Galang Gallardo Garcia Gatdula Gimenez Gomez Gonzales Guerrero Guevara Gutierrez Guzman Herrera Hidalgo Ibarra Ignacio Jacinto Javier Lacson Lagman Lazaro Ledesma Legaspi Lim Lopez Lozada Lozano Luna Mabini Macaraeg Magbanua Magno Malabanan Manalo Mangubat Manuel Marasigan Mariano Marquez Medina Mercado Miranda Molina Montano Morales Natividad Navarro Nieto Nolasco Ocampo Olivares Padilla Palma Pangilinan Panganiban Pascual Pineda Ponce Quiambao Quinto Ramirez Ramos Reyes Rivera Robles Rojas Romero Rosales Roxas Salonga Samonte Sandoval Santiago Santos Sarmiento Serrano Sison Soriano Suarez Tolentino Trinidad Tuazon Urbano Valdez Valencia Velasco Vergara Villamor Villanueva Yambao Zamora';

    /** @return array{name: string, email: string, phone: string} */
    public static function farmer(int $number, bool $legacy = false): array
    {
        if ($number < 1 || $number > 750) {
            throw new \OutOfRangeException('Sample farmer number must be between 1 and 750.');
        }
        $given = explode(' ', self::GIVEN);
        $family = explode(' ', self::FAMILY);
        $index = $number - 1;
        // Preserve the first occurrence of every original name and all family names.
        $first = $legacy || $index < count($given)
            ? $given[$index * 97 % count($given)]
            : explode(' ', self::ADDITIONAL)[$index - count($given)];
        $name = $first.' '.$family[($index * 41 + intdiv($index, count($given))) % count($family)];

        return [
            'name' => $name,
            'email' => Str::slug($name, '.').($legacy ? '@palai.test' : '@gmail.com'),
            'phone' => sprintf('+63900%07d', ($number * 7919 + 2345678) % 10000000),
        ];
    }

    /** Match both contact fields, never an entire public mail domain. */
    public static function number(string $email, ?string $phone): ?int
    {
        if (! str_starts_with((string) $phone, '+63900')) {
            return null;
        }
        static $numbers = [];
        if (! $numbers) {
            foreach (range(1, 750) as $number) {
                foreach ([false, true] as $legacy) {
                    $person = self::farmer($number, $legacy);
                    $numbers[$person['phone']][$person['email']] = $number;
                }
            }
        }

        return $numbers[$phone][strtolower($email)] ?? null;
    }

    public static function officer(int $number): string
    {
        return sprintf('officer-%02d@staff.palai.test', $number);
    }
}
